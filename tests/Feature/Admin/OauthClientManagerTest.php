<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\OauthClientManager;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Client;
use Livewire\Livewire;
use Tests\TestCase;

class OauthClientManagerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole('system_admin');
    }

    public function test_non_admin_cannot_open_the_page(): void
    {
        $agent = User::factory()->create();

        $this->actingAs($agent)->get('/admin/mcp-oauth-clients')->assertForbidden();
    }

    public function test_admin_creates_a_public_pkce_client_and_it_is_audited(): void
    {
        Livewire::actingAs($this->admin)->test(OauthClientManager::class)
            ->set('newClientName', 'Claude Desktop — Support-Team')
            ->set('newRedirectUris', "https://claude.ai/api/mcp/auth_callback\n")
            ->call('createClient')
            ->assertHasNoErrors();

        $client = Client::query()->where('name', 'Claude Desktop — Support-Team')->firstOrFail();
        $this->assertNull($client->secret);
        $this->assertSame(['https://claude.ai/api/mcp/auth_callback'], $client->redirect_uris);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mcp.oauth_client_created', 'user_id' => $this->admin->id]);
    }

    public function test_client_without_redirect_uri_is_rejected(): void
    {
        Livewire::actingAs($this->admin)->test(OauthClientManager::class)
            ->set('newClientName', 'Ohne Redirect')
            ->set('newRedirectUris', "\n  \n")
            ->call('createClient');

        $this->assertSame(0, Client::query()->where('name', 'Ohne Redirect')->count());
    }

    public function test_admin_revokes_a_client_and_it_is_audited(): void
    {
        $client = app(\Laravel\Passport\ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Zu widerrufen', ['https://example.com/callback'], confidential: false,
        );

        Livewire::actingAs($this->admin)->test(OauthClientManager::class)
            ->call('revokeClient', (string) $client->id);

        $this->assertTrue($client->fresh()->revoked);
        $this->assertDatabaseHas('audit_logs', ['action' => 'mcp.oauth_client_revoked', 'user_id' => $this->admin->id]);
    }
}
