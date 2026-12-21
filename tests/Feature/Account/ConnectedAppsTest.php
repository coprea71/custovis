<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Token;
use Tests\TestCase;

class ConnectedAppsTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_page_lists_connected_app(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $client = $this->authorizedClientFor($user);

        $this->actingAs($user)->get(route('account.security'))
            ->assertOk()
            ->assertSee($client->name);
    }

    public function test_user_revokes_own_connected_app(): void
    {
        $user = User::factory()->create();
        $client = $this->authorizedClientFor($user);

        $this->actingAs($user)->delete(route('account.connected-apps.revoke', $client->id))
            ->assertRedirect(route('account.security'));

        $this->assertTrue($user->tokens()->where('client_id', $client->id)->firstOrFail()->revoked);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'mcp.user_connected_app_revoked',
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_revoke_someone_elses_connected_app(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $client = $this->authorizedClientFor($owner);

        $this->actingAs($other)->delete(route('account.connected-apps.revoke', $client->id));

        $this->assertFalse($owner->tokens()->where('client_id', $client->id)->firstOrFail()->revoked);
    }

    private function authorizedClientFor(User $user): Client
    {
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Test-Client', ['https://example.com/callback'], confidential: false,
        );

        Token::query()->create([
            'id' => (string) Str::random(80),
            'user_id' => $user->id,
            'client_id' => $client->id,
            'scopes' => ['mcp:use'],
            'revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        return $client;
    }
}
