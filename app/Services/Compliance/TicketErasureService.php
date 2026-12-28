<?php

namespace App\Services\Compliance;

use App\Exceptions\TicketErasureRefusedException;
use App\Models\ApiClient;
use App\Models\AuditLog;
use App\Models\ChatChannel;
use App\Models\ChatMessage;
use App\Models\InvoiceItem;
use App\Models\Scopes\NotSpamScope;
use App\Models\ServiceAppointment;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\TimeEntry;
use App\Services\AttachmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Irreversible erasure (Art. 17 GDPR) of an API ticket on request of the
 * system that created it. Unlike GdprService nothing is kept for statistics.
 * Tickets carrying billing or on-site evidence are refused for manual review.
 * The customer record is never touched: it may carry a portal login,
 * invoices or an SLA.
 */
class TicketErasureService
{
    /**
     * @return bool false if there is no such ticket for this key
     *
     * @throws TicketErasureRefusedException
     */
    public function erase(int $ticketId, ApiClient $client): bool
    {
        $ticket = null;

        try {
            return DB::transaction(function () use ($ticketId, $client, &$ticket) {
                // Every read up to the delete locks: nobody can move, merge or add
                // evidence in between, and MySQL cannot serve an older snapshot.
                $ticket = $this->tickets()->lockForUpdate()->find($ticketId);

                if ($ticket === null) {
                    return false;
                }

                if ($ticket->team_id !== $client->team_id) {
                    return $this->wasCreatedByTeam($ticket, $client)
                        ? throw new TicketErasureRefusedException('moved')
                        : false;
                }

                $group = $this->mergeGroup($ticket);
                $this->guard($ticket, $group);
                $ids = $group->modelKeys();

                // Files first: a failure rolls back and the caller can retry, no file is orphaned.
                $this->deleteFiles($ids);
                $group->each->delete();
                $this->redactLookups($ticket->requester_email);

                AuditLog::record('ticket.erased_via_api', null, $client->team, null, ['api_client_id' => $client->id, 'ticket_ids' => $ids]);

                return true;
            });
        } catch (TicketErasureRefusedException $exception) {
            // Written after the rollback, so the refusal stays on record.
            AuditLog::record('ticket.erasure_refused', null, $client->team, $ticket, ['api_client_id' => $client->id, 'reason' => $exception->reason]);

            throw $exception;
        }
    }

    /**
     * Tickets from before api_client_id existed are recognised by their creation audit entry.
     */
    private function wasCreatedByTeam(Ticket $ticket, ApiClient $client): bool
    {
        if ($ticket->api_client_id !== null) {
            return $ticket->apiClient?->team_id === $client->team_id;
        }

        return $ticket->source === 'api' && AuditLog::query()
            ->where('action', 'ticket.created')
            ->where('auditable_type', Ticket::class)
            ->where('auditable_id', (string) $ticket->id)
            ->where('team_id', $client->team_id)
            ->exists();
    }

    /**
     * ERP lookup audit entries name the customer by address. Once no ticket
     * of that person is left, only who looked up and when is kept.
     */
    private function redactLookups(?string $email): void
    {
        if ($email === null || $this->tickets()->where('requester_email', $email)->exists()) {
            return;
        }

        AuditLog::query()->where('action', 'erp.customer.lookup')->where('meta->customer_reference', $email)->get()
            ->each(fn (AuditLog $log) => $log->update(['meta' => [...$log->meta, 'customer_reference' => GdprService::PLACEHOLDER]]));
    }

    /**
     * The ticket plus everything connected to it by merging, spam included.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Ticket>
     */
    private function mergeGroup(Ticket $ticket): \Illuminate\Database\Eloquent\Collection
    {
        $root = $ticket;

        $seen = [$root->id]; // bounded: two opposite merges could have formed a cycle

        while ($root->merged_into_id !== null && ! in_array($root->merged_into_id, $seen, true)) {
            $root = $this->tickets()->lockForUpdate()->findOrFail($root->merged_into_id);
            $seen[] = $root->id;
        }

        $ids = collect([$root->id]);
        $frontier = $ids;

        while ($frontier->isNotEmpty()) {
            $frontier = $this->tickets()->whereIn('merged_into_id', $frontier)->whereNotIn('id', $ids)->lockForUpdate()->pluck('id');
            $ids = $ids->merge($frontier);
        }

        return $this->tickets()->whereIn('id', $ids)->lockForUpdate()->get();
    }

    /**
     * @return Builder<Ticket>
     */
    private function tickets(): Builder
    {
        return Ticket::query()->withoutGlobalScope(NotSpamScope::class);
    }

    /**
     * @param  Collection<int, Ticket>  $group
     */
    private function guard(Ticket $ticket, Collection $group): void
    {
        $ids = $group->pluck('id');
        $foreign = $group->count() > 1 && ($ticket->requester_email === null || $group->contains(
            fn (Ticket $member) => $member->team_id !== $ticket->team_id || $member->requester_email !== $ticket->requester_email
        ));

        $reason = match (true) {
            $ticket->source !== 'api' => 'source',
            $foreign => 'merged',
            TimeEntry::query()->whereIn('ticket_id', $ids)->lockForUpdate()->exists() => 'time_entries',
            ServiceAppointment::query()->whereIn('ticket_id', $ids)->lockForUpdate()->exists() => 'appointments',
            InvoiceItem::query()->whereIn('ticket_id', $ids)->lockForUpdate()->exists() => 'invoiced',
            default => null,
        };

        if ($reason !== null) {
            throw new TicketErasureRefusedException($reason);
        }
    }

    /**
     * Database rows go by FK cascade; files on disk do not.
     *
     * @param  array<int, int>  $ticketIds
     */
    private function deleteFiles(array $ticketIds): void
    {
        $messageIds = TicketMessage::query()->whereIn('ticket_id', $ticketIds)->lockForUpdate()->pluck('id');
        TicketAttachment::query()->whereIn('ticket_message_id', $messageIds)->lockForUpdate()->get()
            ->each(fn (TicketAttachment $attachment) => $this->ensure(Storage::disk($attachment->disk)->delete($attachment->path)));

        $channelIds = ChatChannel::query()->whereIn('ticket_id', $ticketIds)->lockForUpdate()->pluck('id');
        ChatMessage::query()->whereIn('channel_id', $channelIds)->whereNotNull('attachment_path')->lockForUpdate()->get()
            ->each(fn (ChatMessage $message) => $this->ensure(Storage::disk($message->attachment_disk)->delete($message->attachment_path)));

        foreach ($ticketIds as $id) {
            $this->ensure(Storage::disk(AttachmentService::DISK)->deleteDirectory("ticket-attachments/{$id}"));
        }
    }

    private function ensure(bool $deleted): void
    {
        if (! $deleted) {
            throw new RuntimeException('Datei eines Tickets ließ sich nicht löschen.');
        }
    }
}
