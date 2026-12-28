<?php

namespace Tests\Feature\Api;

use App\Livewire\Agent\Team\ApiKeyManager;
use App\Models\ApiClient;
use App\Models\AuditLog;
use App\Models\ChatChannel;
use App\Models\ChatMessage;
use App\Models\Customer;
use App\Models\ServiceAppointment;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketMergeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class TicketApiErasureTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    private ApiClient $client;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->team = Team::query()->create(['name' => 'A', 'slug' => 'a']);
        [$this->client, $this->token] = $this->makeClient($this->team);
    }

    public function test_deletes_ticket_with_messages_files_and_ticket_chat_but_keeps_customer(): void
    {
        $customer = Customer::factory()->create(['email' => 'kunde@example.com']);
        $ticket = $this->ticket();
        $path = "ticket-attachments/{$ticket->id}/foto.png";
        Storage::disk('local')->put($path, 'x');
        $ticket->messages()->first()->attachments()->create(['disk' => 'local', 'path' => $path, 'original_name' => 'foto.png', 'mime_type' => 'image/png', 'size_bytes' => 1]);
        $channel = ChatChannel::query()->create(['type' => ChatChannel::TYPE_TICKET, 'ticket_id' => $ticket->id, 'name' => 'T']);
        Storage::disk('local')->put('chat-attachments/c.png', 'x');
        ChatMessage::query()->create(['channel_id' => $channel->id, 'body' => 'intern', 'attachment_disk' => 'local', 'attachment_path' => 'chat-attachments/c.png']);

        $this->erase($ticket->id)->assertNoContent();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
        $this->assertDatabaseCount('ticket_messages', 0);
        $this->assertDatabaseCount('ticket_attachments', 0);
        $this->assertDatabaseCount('chat_messages', 0);
        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertMissing('chat-attachments/c.png');
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $log = AuditLog::query()->where('action', 'ticket.erased_via_api')->firstOrFail();
        $this->assertStringNotContainsString('kunde@example.com', json_encode($log->meta));
    }

    public function test_spam_ticket_is_deleted_too(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['spam_at' => now()]);

        $this->erase($ticket->id)->assertNoContent();

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
    }

    public function test_key_without_delete_ability_is_forbidden(): void
    {
        [, $token] = $this->makeClient($this->team, ['tickets.create', 'tickets.view']);
        $ticket = $this->ticket();

        $this->withToken($token)->deleteJson("/api/v1/tickets/{$ticket->id}")->assertForbidden();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
    }

    public function test_unknown_and_foreign_tickets_are_reported_missing(): void
    {
        $other = Team::query()->create(['name' => 'B', 'slug' => 'b']);
        $foreign = $this->ticket(['team_id' => $other->id, 'api_client_id' => null]);

        $this->erase($foreign->id)->assertNotFound();
        $this->erase(999999)->assertNotFound();

        $this->assertDatabaseHas('tickets', ['id' => $foreign->id]);
    }

    public function test_own_ticket_moved_to_another_team_conflicts_even_after_key_rotation(): void
    {
        $other = Team::query()->create(['name' => 'B', 'slug' => 'b']);
        [$oldKey] = $this->makeClient($this->team);
        $ticket = $this->ticket(['api_client_id' => $oldKey->id]);
        $ticket->update(['team_id' => $other->id]);

        $this->erase($ticket->id)->assertConflict();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
    }

    public function test_moved_ticket_from_before_key_tracking_still_conflicts(): void
    {
        $other = Team::query()->create(['name' => 'B', 'slug' => 'b']);
        $ticket = $this->ticket(['api_client_id' => null]);
        $ticket->update(['team_id' => $other->id]);

        $this->erase($ticket->id)->assertConflict()->assertJsonPath('reason', 'moved');
    }

    public function test_address_in_erp_lookup_log_is_redacted_with_the_last_ticket(): void
    {
        $log = AuditLog::record('erp.customer.lookup', null, $this->team, null, ['customer_reference' => 'kunde@example.com', 'source' => 'ticket']);
        $first = $this->ticket();
        $last = $this->ticket();

        $this->erase($first->id)->assertNoContent();
        $this->assertSame('kunde@example.com', $log->fresh()->meta['customer_reference']);

        $this->erase($last->id)->assertNoContent();
        $this->assertSame('[anonymisiert]', $log->fresh()->meta['customer_reference']);
    }

    public function test_ticket_not_created_by_api_conflicts(): void
    {
        $ticket = $this->ticket(['source' => 'mailbox']);

        $this->erase($ticket->id)->assertConflict();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
    }

    public function test_time_entries_and_appointments_block_deletion(): void
    {
        $timed = $this->ticket();
        $timed->timeEntries()->create(['work_date' => now(), 'minutes' => 15]);
        $visited = $this->ticket();
        ServiceAppointment::query()->create(['ticket_id' => $visited->id, 'scheduled_start' => now(), 'scheduled_end' => now()->addHour(), 'address' => 'Testweg 1']);

        $this->erase($timed->id)->assertConflict()->assertJsonPath('reason', 'time_entries');
        $this->erase($visited->id)->assertConflict()->assertJsonPath('reason', 'appointments');

        $this->assertDatabaseCount('tickets', 2);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.erasure_refused']);
    }

    public function test_merged_tickets_of_the_same_requester_are_deleted_together(): void
    {
        $source = $this->ticket();
        $target = $this->ticket(['source' => 'mailbox', 'api_client_id' => null]);
        app(TicketMergeService::class)->merge($target, collect([$source]), User::factory()->create());

        $this->erase($source->id)->assertNoContent();

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('ticket_messages', 0);
    }

    public function test_merged_tickets_of_different_requesters_conflict(): void
    {
        $source = $this->ticket();
        $target = $this->ticket(['requester_email' => 'fremd@example.com']);
        app(TicketMergeService::class)->merge($target, collect([$source]), User::factory()->create());

        $this->erase($source->id)->assertConflict()->assertJsonPath('reason', 'merged');
        $this->erase($target->id)->assertConflict();

        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_creating_via_api_records_the_creating_key(): void
    {
        $id = $this->withToken($this->token)->postJson('/api/v1/tickets', [
            'subject' => 'S', 'body' => 'B', 'requester_email' => 'kunde@example.com',
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('tickets', ['id' => $id, 'api_client_id' => $this->client->id]);
    }

    public function test_delete_right_is_opt_in_on_new_keys(): void
    {
        $admin = User::factory()->create();
        $this->team->users()->attach($admin, ['role_in_team' => 'team_admin']);
        $form = Livewire::actingAs($admin)->test(ApiKeyManager::class, ['team' => $this->team]);

        $form->set('newClientName', 'ohne')->call('createClient');
        $form->set('newClientName', 'mit')->set('allowTicketDelete', true)->call('createClient');

        $abilities = fn (string $name) => ApiClient::query()->where('name', $name)->firstOrFail()->tokens->first()->abilities;
        $this->assertNotContains('tickets.delete', $abilities('ohne'));
        $this->assertContains('tickets.delete', $abilities('mit'));
    }

    /**
     * @param  list<string>  $abilities
     * @return array{ApiClient, string}
     */
    private function makeClient(Team $team, array $abilities = ['tickets.create', 'tickets.view', 'tickets.delete']): array
    {
        $client = ApiClient::query()->create(['team_id' => $team->id, 'name' => 'Client', 'created_by' => User::factory()->create()->id]);

        return [$client, $client->createToken('test', $abilities)->plainTextToken];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ticket(array $attributes = []): Ticket
    {
        $ticket = Ticket::query()->create([
            'team_id' => $this->team->id,
            'api_client_id' => $this->client->id,
            'source' => 'api',
            'subject' => 'Hilfe',
            'requester_email' => 'kunde@example.com',
            ...$attributes,
        ]);
        $ticket->messages()->create(['visibility' => 'public', 'direction' => 'incoming', 'body_text' => 'Text', 'message_id' => "<{$ticket->id}@test>"]);

        return $ticket;
    }

    private function erase(int $id): TestResponse
    {
        return $this->withToken($this->token)->deleteJson("/api/v1/tickets/{$id}");
    }
}
