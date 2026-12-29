<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAttachmentDownloadTest extends TestCase
{
    use RefreshDatabase;

    private Customer $alice;

    private Ticket $ticket;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RolesAndPermissionsSeeder::class);

        $team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $this->agent = User::factory()->create();
        $this->agent->assignRole('agent');
        $this->agent->teams()->attach($team, ['role_in_team' => 'agent']);
        $this->alice = Customer::factory()->create(['email' => 'alice@example.com']);
        $this->ticket = Ticket::query()->create(['team_id' => $team->id, 'subject' => 'Anhang', 'source' => 'manual', 'customer_id' => $this->alice->id]);
    }

    public function test_team_agent_downloads_attachment_and_foreign_agent_does_not(): void
    {
        $attachment = $this->attachment(TicketMessage::VISIBILITY_INTERNAL_NOTE);
        $foreign = User::factory()->create();
        $foreign->assignRole('agent');

        $this->actingAs($this->agent)->get(route('agent.attachments.show', $attachment))
            ->assertOk()->assertDownload('bild.png');
        $this->actingAs($foreign)->get(route('agent.attachments.show', $attachment))->assertNotFound();
    }

    public function test_customer_downloads_only_public_attachments_of_own_tickets(): void
    {
        $public = $this->attachment(TicketMessage::VISIBILITY_PUBLIC);
        $internal = $this->attachment(TicketMessage::VISIBILITY_INTERNAL_NOTE);
        $bob = Customer::factory()->create(['email' => 'bob@example.com']);

        $this->actingAs($this->alice, 'customer')->get(route('portal.attachments.show', $public))->assertDownload('bild.png');
        $this->actingAs($this->alice, 'customer')->get(route('portal.attachments.show', $internal))->assertNotFound();
        $this->actingAs($bob, 'customer')->get(route('portal.attachments.show', $public))->assertNotFound();
    }

    public function test_missing_file_is_not_found_instead_of_a_server_error(): void
    {
        $attachment = $this->attachment(TicketMessage::VISIBILITY_PUBLIC);
        Storage::disk('local')->delete('t/bild.png');

        $this->actingAs($this->agent)->get(route('agent.attachments.show', $attachment))->assertNotFound();
        $this->actingAs($this->alice, 'customer')->get(route('portal.attachments.show', $attachment))->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $attachment = $this->attachment(TicketMessage::VISIBILITY_PUBLIC);

        $this->get(route('agent.attachments.show', $attachment))->assertRedirect();
        $this->get(route('portal.attachments.show', $attachment))->assertRedirect('/portal/login');
    }

    public function test_ticket_views_link_the_attachment(): void
    {
        $attachment = $this->attachment(TicketMessage::VISIBILITY_PUBLIC);

        $this->actingAs($this->agent)->get(route('agent.tickets.show', $this->ticket))
            ->assertSee(route('agent.attachments.show', $attachment), false);
        $this->actingAs($this->alice, 'customer')->get(route('portal.tickets.show', $this->ticket))
            ->assertSee(route('portal.attachments.show', $attachment), false);
    }

    private function attachment(string $visibility): TicketAttachment
    {
        $message = $this->ticket->messages()->create(['visibility' => $visibility, 'direction' => 'incoming', 'body_text' => 'x']);
        Storage::disk('local')->put('t/bild.png', 'png');

        return TicketAttachment::query()->create([
            'ticket_message_id' => $message->id, 'disk' => 'local', 'path' => 't/bild.png',
            'original_name' => 'bild.png', 'mime_type' => 'image/png', 'size_bytes' => 3,
        ]);
    }
}
