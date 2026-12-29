<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\ServiceCatalogItem;
use App\Models\Setting;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketServiceRequest;
use Illuminate\Support\Facades\DB;

class ServiceCatalogService
{
    /** Team that receives portal requests outside the catalog; unset = not offered. */
    public const FREE_REQUEST_TEAM_KEY = 'portal.free_request_team_id';

    public static function freeRequestTeam(): ?Team
    {
        $id = Setting::read(self::FREE_REQUEST_TEAM_KEY);

        return $id === null ? null : Team::query()->find((int) $id);
    }

    public static function portalRequestsAvailable(): bool
    {
        return app(ModuleAccess::class)->enabled('service-catalog') || self::freeRequestTeam() !== null;
    }

    public function createFreeRequest(Customer $customer, string $subject, string $description): Ticket
    {
        $team = self::freeRequestTeam() ?? abort(404);

        return DB::transaction(function () use ($team, $customer, $subject, $description) {
            $ticket = Ticket::query()->create([
                'team_id' => $team->id,
                'type' => 'support_ticket',
                'source' => 'portal',
                'subject' => $subject,
                'customer_id' => $customer->id,
                'requester_email' => $customer->email,
                'requester_name' => $customer->name,
            ]);
            $this->addCustomerMessage($ticket, $customer, $description);

            return $ticket;
        });
    }

    public function createRequest(
        ServiceCatalogItem $item,
        ?string $requesterEmail = null,
        ?string $requesterName = null,
        ?Customer $customer = null,
        ?string $description = null,
    ): Ticket {
        return DB::transaction(function () use ($item, $requesterEmail, $requesterName, $customer, $description) {
            $ticket = Ticket::query()->create([
                'team_id' => $item->team_id,
                'type' => 'service_request',
                'source' => 'service_catalog',
                'subject' => $item->name,
                'customer_id' => $customer?->id,
                'requester_email' => $requesterEmail,
                'requester_name' => $requesterName,
            ]);

            TicketServiceRequest::query()->create([
                'ticket_id' => $ticket->id,
                'service_catalog_item_id' => $item->id,
            ]);

            if ($description !== null) {
                $this->addCustomerMessage($ticket, $customer, $description);
            }

            return $ticket;
        });
    }

    private function addCustomerMessage(Ticket $ticket, ?Customer $customer, string $description): void
    {
        $ticket->messages()->create([
            'visibility' => TicketMessage::VISIBILITY_PUBLIC,
            'direction' => 'incoming',
            'author_customer_id' => $customer?->id,
            'body_text' => $description,
            'body_html' => nl2br(e($description)),
        ]);
    }
}
