<?php

namespace Tests\Feature\Portal;

use App\Models\Customer;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_ticket_asks_for_the_customer_only_after_a_support_answer(): void
    {
        $this->withoutVite();
        $team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $customer = Customer::factory()->create();
        $ticket = Ticket::query()->create(['team_id' => $team->id, 'source' => 'manual', 'subject' => 'X', 'status' => 'pending', 'customer_id' => $customer->id]);
        $ticket->messages()->create(['visibility' => TicketMessage::VISIBILITY_PUBLIC, 'direction' => 'incoming', 'body_text' => 'Frage']);

        $this->actingAs($customer, 'customer');
        $this->get('/portal')->assertSee('In Bearbeitung')->assertDontSee('Wartet auf Ihre Antwort');

        $ticket->messages()->create(['visibility' => TicketMessage::VISIBILITY_PUBLIC, 'direction' => 'outgoing', 'body_text' => 'Rückfrage']);

        $this->get('/portal')->assertSee('Wartet auf Ihre Antwort');
        $this->get("/portal/tickets/{$ticket->id}")->assertSee('Wartet auf Ihre Antwort');
    }
}
