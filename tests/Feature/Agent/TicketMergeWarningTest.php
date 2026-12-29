<?php

namespace Tests\Feature\Agent;

use App\Livewire\Agent\TicketWorkspace;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketMergeWarningTest extends TestCase
{
    use RefreshDatabase;

    public function test_merging_tickets_of_different_or_unknown_requesters_is_warned_about(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $agent = User::factory()->create();
        $agent->assignRole('agent');
        $agent->teams()->attach($team, ['role_in_team' => 'agent']);
        $ticket = fn (array $data) => Ticket::query()->create(['team_id' => $team->id, 'source' => 'api', 'subject' => 'X', ...$data])->id;
        $mail = $ticket(['requester_email' => 'a@example.com']);
        $same = $ticket(['requester_email' => 'a@example.com']);
        $phone = $ticket(['requester_phone' => '+49 30 1234567']);

        $component = Livewire::actingAs($agent)->test(TicketWorkspace::class)->call('toggleMergeMode');

        $component->set('mergeSelection', [$mail, $same])->assertDontSee('verschiedenen Personen');
        $component->set('mergeSelection', [$mail, $phone])->assertSee('verschiedenen Personen');
    }
}
