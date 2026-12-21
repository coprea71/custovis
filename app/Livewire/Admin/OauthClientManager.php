<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin-Oberfläche für OAuth-Clients am MCP-Nutzerpfad (/mcp/user): bewusst
 * keine offene Selbstregistrierung (DCR), siehe bootstrap/app.php — ein
 * Admin legt jeden Client, der sich später per OAuth anmelden darf, hier
 * manuell an. Erzeugte Clients sind öffentlich/PKCE (kein Client-Secret),
 * passend für Desktop-/CLI-KI-Clients.
 */
#[Layout('layouts.admin')]
class OauthClientManager extends Component
{
    public string $newClientName = '';

    public string $newRedirectUris = '';

    public ?string $createdClientId = null;

    public function mount(): void
    {
        Gate::authorize('mcp.oauth_clients.manage');
    }

    public function createClient(ClientRepository $clients): void
    {
        Gate::authorize('mcp.oauth_clients.manage');

        $this->validate([
            'newClientName' => ['required', 'string', 'max:255'],
            'newRedirectUris' => ['required', 'string'],
        ]);

        $redirectUris = collect(preg_split('/\r?\n/', $this->newRedirectUris))
            ->map(fn (string $uri) => trim($uri))
            ->filter()
            ->values()
            ->all();

        if ($redirectUris === []) {
            $this->addError('newRedirectUris', 'Mindestens eine Redirect-URI ist nötig.');

            return;
        }

        $client = $clients->createAuthorizationCodeGrantClient(
            name: $this->newClientName,
            redirectUris: $redirectUris,
            confidential: false,
        );

        AuditLog::record('mcp.oauth_client_created', Auth::user(), null, $client, [
            'name' => $client->name,
            'redirect_uris' => $redirectUris,
        ]);

        $this->createdClientId = (string) $client->id;
        $this->reset(['newClientName', 'newRedirectUris']);
    }

    public function revokeClient(string $clientId): void
    {
        Gate::authorize('mcp.oauth_clients.manage');

        $client = $this->managedClient($clientId);
        $client->forceFill(['revoked' => true])->save();

        AuditLog::record('mcp.oauth_client_revoked', Auth::user(), null, $client, ['name' => $client->name]);
    }

    public function dismissCreatedClientId(): void
    {
        $this->createdClientId = null;
    }

    public function render()
    {
        return view('livewire.admin.oauth-client-manager', [
            'clients' => Client::query()->whereNull('owner_id')->orderByDesc('created_at')->get(),
        ]);
    }

    private function managedClient(string $clientId): Client
    {
        return Client::query()->whereNull('owner_id')->findOrFail($clientId);
    }
}
