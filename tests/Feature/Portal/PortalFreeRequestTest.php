<?php

namespace Tests\Feature\Portal;

use App\Livewire\Admin\ServiceCatalogManager;
use App\Livewire\Portal\NewRequest;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ModuleAccess;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalFreeRequestTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    private User $admin;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([RolesAndPermissionsSeeder::class, ModuleSeeder::class]);
        $this->team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('system_admin');
        $this->customer = Customer::factory()->create();
    }

    public function test_free_request_is_offered_only_after_the_admin_chose_a_team(): void
    {
        $this->actingAs($this->customer, 'customer')->get('/portal/requests/new')->assertDontSee('Etwas anderes');
        Livewire::actingAs($this->customer, 'customer')->test(NewRequest::class)
            ->set('service_catalog_item_id', 0)->set('subject', 'Drucker')->set('description', 'geht nicht')
            ->call('submit')->assertHasErrors('service_catalog_item_id');

        $this->chooseTeam();

        $this->actingAs($this->customer, 'customer')->get('/portal/requests/new')->assertSee('Etwas anderes');
        Livewire::actingAs($this->customer, 'customer')->test(NewRequest::class)
            ->set('service_catalog_item_id', 0)->set('description', 'geht nicht')
            ->call('submit')->assertHasErrors('subject')
            ->set('subject', 'Drucker druckt nicht')->call('submit')->assertHasNoErrors();

        $ticket = Ticket::query()->where('subject', 'Drucker druckt nicht')->firstOrFail();
        $this->assertSame([$this->team->id, 'support_ticket', 'portal', $this->customer->id], [$ticket->team_id, $ticket->type, $ticket->source, $ticket->customer_id]);
        $this->assertSame('geht nicht', $ticket->messages()->firstOrFail()->body_text);
    }

    public function test_free_request_works_without_the_service_catalog_module(): void
    {
        Module::query()->where('slug', 'service-catalog')->update(['enabled' => false]);
        $this->actingAs($this->customer, 'customer')->get('/portal/requests/new')->assertNotFound();

        $this->chooseTeam();

        $this->actingAs($this->customer, 'customer')->get('/portal/requests/new')->assertOk()->assertSee('Etwas anderes');
        $this->actingAs($this->customer, 'customer')->get('/portal')->assertSee('Neue Anfrage');
    }

    public function test_admin_can_switch_free_requests_off_while_the_catalog_module_is_disabled(): void
    {
        $this->chooseTeam();
        Module::query()->where('slug', 'service-catalog')->update(['enabled' => false]);
        app(ModuleAccess::class)->flush();

        $this->actingAs($this->admin)->get('/admin/service-catalog')->assertOk()
            ->assertSee('Freie Anfragen')->assertDontSee('Neuer Eintrag');
        Livewire::actingAs($this->admin)->test(ServiceCatalogManager::class)->set('freeRequestTeamId', 0);
        Livewire::actingAs($this->admin)->test(ServiceCatalogManager::class)->call('create')->assertNotFound();

        $this->actingAs($this->customer, 'customer')->get('/portal/requests/new')->assertNotFound();
    }

    public function test_requests_are_limited_per_customer(): void
    {
        $this->chooseTeam();
        $form = Livewire::actingAs($this->customer, 'customer')->test(NewRequest::class)
            ->set('service_catalog_item_id', 0)->set('subject', 'S')->set('description', 'D');

        foreach (range(1, NewRequest::MAX_PER_HOUR) as $ignored) {
            $form->set('subject', 'S')->set('description', 'D')->call('submit')->assertHasNoErrors();
        }
        $form->set('subject', 'S')->set('description', 'D')->call('submit')->assertHasErrors('description');

        $this->assertSame(NewRequest::MAX_PER_HOUR, Ticket::query()->count());
    }

    private function chooseTeam(): void
    {
        Livewire::actingAs($this->admin)->test(ServiceCatalogManager::class)
            ->set('freeRequestTeamId', $this->team->id)->assertHasNoErrors();
    }
}
