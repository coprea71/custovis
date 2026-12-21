<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Prüft, dass die Passport-Consent-Seite (/oauth/authorize) wie /agent,
 * /admin, /field aktives Konto + bestätigte 2FA verlangt (config/passport.php
 * 'middleware' in AppServiceProvider::boot()) — nicht Passports eigene,
 * bereits getestete Autorisierungslogik selbst.
 */
class OauthConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorize_page_requires_confirmed_two_factor_in_production(): void
    {
        $user = User::factory()->create(['active' => true]);
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Test-Client', ['https://example.com/callback'], confidential: false,
        );

        $this->app['env'] = 'production';

        $this->actingAs($user)->get($this->authorizeUrl($client->id))
            ->assertRedirect(route('account.security'));

        $user->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($user)->get($this->authorizeUrl($client->id))->assertOk();
    }

    public function test_token_endpoint_is_unaffected_by_two_factor_requirement(): void
    {
        $this->app['env'] = 'production';

        // Kein Redirect auf account.security und kein 403 durch unsere
        // Middleware — nur der normale OAuth2-Fehler ohne Web-Session.
        $response = $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'code' => 'invalid', 'client_id' => 'x']);
        $response->assertJsonStructure(['error']);
        $this->assertContains($response->getStatusCode(), [400, 401]);
    }

    private function authorizeUrl(string $clientId): string
    {
        return '/oauth/authorize?'.http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => 'https://example.com/callback',
            'response_type' => 'code',
            'scope' => McpRegistrar::OAUTH_SCOPE,
            'code_challenge' => 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
            'code_challenge_method' => 'S256',
            'state' => 'xyz',
        ]);
    }
}
