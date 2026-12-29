<?php

namespace App\Services\Compliance;

use App\Models\AppointmentDelivery;
use App\Models\AppointmentSignature;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Scopes\NotSpamScope;
use App\Models\ServiceAppointment;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Art. 15 (export) and Art. 17 (erasure by anonymisation) for a data
 * subject identified by customer id, e-mail address or phone number.
 * Anonymisation keeps tickets for statistics/audit but removes everything
 * that identifies the person (11.md).
 */
class GdprService
{
    /** @var list<int> tickets the last export or anonymisation could not fully attribute */
    public array $manualReview = [];

    public const PLACEHOLDER = '[anonymisiert]';

    /**
     * @return array{customer: Customer|null, email: string|null, phone: string|null}
     */
    public function subject(string $identifier): array
    {
        $identifier = trim($identifier);
        $customer = ctype_digit($identifier) ? Customer::query()->find((int) $identifier)
            : (str_contains($identifier, '@') ? Customer::query()->where('email', $identifier)->first() : null);

        return [
            'customer' => $customer,
            'email' => $customer?->email ?? (str_contains($identifier, '@') ? $identifier : null),
            'phone' => ! ctype_digit($identifier) && ! str_contains($identifier, '@') ? $identifier : null,
        ];
    }

    /**
     * @param  array{customer: Customer|null, email: string|null, phone: string|null}  $subject
     * @return Builder<Ticket>
     */
    public function tickets(array $subject): Builder
    {
        return Ticket::query()->withoutGlobalScope(NotSpamScope::class)->where(fn (Builder $query) => $query
            ->when($subject['customer'], fn (Builder $q) => $q->orWhere('customer_id', $subject['customer']->id))
            ->when($subject['email'], fn (Builder $q) => $q->orWhere('requester_email', $subject['email']))
            ->when($subject['phone'], fn (Builder $q) => $q->orWhere('requester_phone', $subject['phone']))
            ->when(! $subject['customer'] && ! $subject['email'] && ! $subject['phone'], fn (Builder $q) => $q->whereRaw('1 = 0')));
    }

    /**
     * @param  array{customer: Customer|null, email: string|null, phone: string|null}  $subject
     * @return array<string, mixed>
     */
    public function export(array $subject): array
    {
        $tickets = $this->exportTickets($subject);

        return [
            'exported_at' => now()->toIso8601String(),
            'customer' => $subject['customer']?->only(['id', 'name', 'company', 'email', 'phone', 'mobile', 'street', 'postal_code', 'city', 'country', 'vat_id', 'buyer_reference', 'notes', 'created_at']),
            // Invoices stay out of anonymisation (statutory retention, Art. 17 (3) b GDPR) but belong in the access report.
            'invoices' => $subject['customer'] ? Invoice::query()->where('customer_id', $subject['customer']->id)->whereNotNull('number')
                ->get(['number', 'type', 'status', 'issue_date', 'gross_cents', 'buyer'])->toArray() : [],
            'tickets' => $tickets,
            // Merged tickets whose messages could not all be attributed: check by hand before sending.
            'manual_review' => $this->manualReview,
        ];
    }

    /**
     * After a merge a person's messages can live in another ticket, next to those
     * of other persons; only their own are listed, under their own ticket.
     *
     * @param  array{customer: Customer|null, email: string|null, phone: string|null}  $subject
     * @return list<array<string, mixed>>
     */
    private function exportTickets(array $subject): array
    {
        $own = $this->tickets($subject)->get();
        $messages = [];
        $done = [];
        $this->manualReview = [];

        foreach ($own as $ticket) {
            if (in_array($ticket->id, $done, true)) {
                continue;
            }

            $group = $this->mergeGroup($ticket);
            $mine = $this->messagesOf($group, $group->whereIn('id', $own->pluck('id'))->values());

            foreach ($mine['own']->where('visibility', TicketMessage::VISIBILITY_PUBLIC) as $message) {
                $origin = $message->original_ticket_id ?: $message->ticket_id;
                $messages[$own->contains('id', $origin) ? $origin : $ticket->id][] = $message->only(['direction', 'body_text', 'created_at']);
            }

            if ($mine['unclear']) {
                $this->manualReview[] = $group->firstWhere('merged_into_id', null)?->id ?? $ticket->id;
            }

            $done = [...$done, ...$group->pluck('id')->all()];
        }

        return $own->map(fn (Ticket $ticket) => [
            ...$ticket->only(['id', 'subject', 'status', 'type', 'source', 'requester_name', 'requester_email', 'requester_phone', 'created_at', 'closed_at']),
            'messages' => $messages[$ticket->id] ?? [],
        ])->all();
    }

    /**
     * @param  array{customer: Customer|null, email: string|null, phone: string|null}  $subject
     */
    public function anonymize(array $subject, ?User $by): int
    {
        $own = $this->tickets($subject)->get();
        $this->manualReview = [];

        DB::transaction(function () use ($own, $subject) {
            $done = [];

            foreach ($own as $ticket) {
                if (in_array($ticket->id, $done, true)) {
                    continue;
                }

                $group = $this->mergeGroup($ticket);
                $mine = $this->messagesOf($group, $group->whereIn('id', $own->pluck('id'))->values());
                $this->anonymizeContent($mine['tickets'], $mine['own']);
                $done = [...$done, ...$group->pluck('id')->all()];

                if ($mine['unclear']) {
                    $this->manualReview[] = $group->firstWhere('merged_into_id', null)?->id ?? $ticket->id;
                }
            }

            $subject['customer']?->forceFill([
                'name' => self::PLACEHOLDER,
                'email' => 'anonymized-'.$subject['customer']->id.'@invalid.invalid',
                'phone' => null, 'mobile' => null, 'street' => null, 'postal_code' => null, 'city' => null, 'notes' => null,
                'company' => null, 'vat_id' => null, 'buyer_reference' => null,
                'password' => Str::random(64),
            ])->save();
        });

        AuditLog::record('gdpr.anonymized', $by, null, null, ['customer_id' => $subject['customer']?->id, 'ticket_count' => $own->count(), 'manual_review' => $this->manualReview]);

        return $own->count();
    }

    /** The disk only returns false; dropping the record then would leave an untraceable file. */
    private function deleteAttachment(TicketAttachment $attachment): void
    {
        if (! Storage::disk($attachment->disk)->delete($attachment->path)) {
            throw new RuntimeException("Anhang {$attachment->id} konnte nicht gelöscht werden.");
        }

        $attachment->delete();
    }

    /** Anonymises a ticket together with everything connected to it by merging. */
    public function anonymizeTicket(Ticket $ticket): void
    {
        $group = $this->mergeGroup($ticket);

        $this->anonymizeContent($group, $this->messagesOfGroup($group));
    }

    /**
     * The ticket plus everything connected to it by merging, spam included.
     *
     * @return Collection<int, Ticket>
     */
    public function mergeGroup(Ticket $ticket): Collection
    {
        $all = fn () => Ticket::query()->withoutGlobalScope(NotSpamScope::class);
        $seen = [$ticket->id]; // bounded: two opposite merges could have formed a cycle

        while ($ticket->merged_into_id !== null && ! in_array($ticket->merged_into_id, $seen, true)
            && ($target = $all()->find($ticket->merged_into_id))) {
            $ticket = $target;
            $seen[] = $ticket->id;
        }

        $ids = collect([$ticket->id]);

        for ($frontier = $ids; $frontier->isNotEmpty(); $ids = $ids->merge($frontier)) {
            $frontier = $all()->whereIn('merged_into_id', $frontier)->whereNotIn('id', $ids)->pluck('id');
        }

        return $all()->whereIn('id', $ids)->get();
    }

    /**
     * Which messages of a merge group belong to the persons behind $own. Without
     * a foreign person in the group that is all of them.
     *
     * @param  Collection<int, Ticket>  $group
     * @param  Collection<int, Ticket>  $own
     * @return array{own: Collection<int, TicketMessage>, tickets: Collection<int, Ticket>, unclear: bool}
     */
    private function messagesOf(Collection $group, Collection $own): array
    {
        $emails = $own->pluck('requester_email')->filter();
        $phones = $own->pluck('requester_phone')->filter();
        $customers = $own->pluck('customer_id')->filter();

        // Only what the request itself found: a shared phone number or company account does not make two persons one.
        [$tickets, $foreign] = $group->partition(fn (Ticket $member) => $own->contains('id', $member->id));

        $messages = $this->messagesOfGroup($group);
        $unknown = $messages->contains(fn (TicketMessage $m) => $m->original_ticket_id === 0);
        // The stub it came from has been deleted since.
        $orphaned = $messages->contains(fn (TicketMessage $m) => $m->original_ticket_id && ! $group->contains('id', $m->original_ticket_id));

        // Unknown origins without any stub left mean the other ticket is gone.
        if ($foreign->isEmpty() && ! $orphaned && (! $unknown || $group->count() > 1)) {
            return ['own' => $messages, 'tickets' => $tickets, 'unclear' => false];
        }

        $foreignEmails = $foreign->pluck('requester_email')->filter()->diff($emails);
        $foreignCustomers = $foreign->pluck('customer_id')->filter()->diff($customers);
        $mine = $messages->filter(function (TicketMessage $message) use ($tickets, $emails, $customers, $foreignEmails, $foreignCustomers) {
            $author = Str::lower((string) $message->external_author_email);

            if ($emails->contains($author) || $customers->contains($message->author_customer_id)) {
                return true;
            }

            // 0 = merged before origins were recorded: only the author above can tell.
            return $message->original_ticket_id !== 0
                && $tickets->contains('id', $message->original_ticket_id ?? $message->ticket_id)
                && ! $foreignEmails->contains($author)
                && ! $foreignCustomers->contains($message->author_customer_id);
        });

        $shared = $foreign->contains(fn (Ticket $member) => $phones->contains($member->requester_phone) || $customers->contains($member->customer_id));

        return ['own' => $mine, 'tickets' => $tickets, 'unclear' => $unknown || $orphaned || $shared];
    }

    /**
     * @param  Collection<int, Ticket>  $group
     * @return Collection<int, TicketMessage>
     */
    private function messagesOfGroup(Collection $group): Collection
    {
        return TicketMessage::query()->whereIn('ticket_id', $group->pluck('id'))->with('attachments')->orderBy('id')->get();
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     * @param  Collection<int, TicketMessage>  $messages
     */
    private function anonymizeContent(Collection $tickets, Collection $messages): void
    {
        $tickets->each(fn (Ticket $ticket) => $ticket->forceFill([
            'subject' => self::PLACEHOLDER, 'requester_name' => self::PLACEHOLDER,
            'requester_email' => null, 'requester_phone' => null, 'customer_id' => null,
        ])->saveQuietly());

        // Automatic mails are filled in with the customer's name and subject, so they go too.
        $messages->filter(fn (TicketMessage $m) => $m->direction === 'incoming' || $m->automatic)->each(function (TicketMessage $message) {
            $message->attachments->each($this->deleteAttachment(...));
            $message->forceFill(['body_text' => self::PLACEHOLDER, 'body_html' => null, 'external_author_name' => null, 'external_author_email' => null])->save();
        });

        $this->deleteSupportUploads($messages);

        $ofTickets = fn ($q) => $q->whereIn('ticket_id', $tickets->pluck('id'));

        AppointmentDelivery::query()->whereHas('appointment', $ofTickets)
            ->update(['recipient_name' => self::PLACEHOLDER, 'recipient_email' => null, 'recipient_phone' => null]);

        // The delivery signature stays: it is the proof of delivery, like the delivery note.
        AppointmentSignature::query()->where('context', 'checklist')
            ->whereIn('appointment_id', ServiceAppointment::query()->where($ofTickets)->select('id'))
            ->get()->each(function (AppointmentSignature $signature) {
                if (! Storage::disk($signature->disk)->delete($signature->path)) {
                    throw new RuntimeException("Unterschrift {$signature->id} konnte nicht gelöscht werden.");
                }

                $signature->delete();
            });
    }

    /**
     * Files the support attached often concern the customer; delivery notes are proof and stay.
     *
     * @param  Collection<int, TicketMessage>  $messages
     */
    private function deleteSupportUploads(Collection $messages): void
    {
        $deliveryNotes = AppointmentDelivery::query()->whereNotNull('pdf_attachment_id')->select('pdf_attachment_id');

        TicketAttachment::query()
            ->whereIn('ticket_message_id', $messages->whereNotNull('author_user_id')->pluck('id'))
            ->whereNotIn('id', $deliveryNotes)
            ->get()
            ->each($this->deleteAttachment(...));
    }
}
