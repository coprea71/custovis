<div class="space-y-6 max-w-3xl">
    <div>
        <h1 class="text-xl font-semibold text-slatecalm-900 mb-1">MCP-Clients (OAuth-Anmeldung)</h1>
        <p class="text-sm text-slate-500">
            Clients, mit denen sich Nutzer per OAuth am persönlichen MCP-Zugang (<code>{{ url('/mcp/user') }}</code>) anmelden dürfen.
            Es gibt keine offene Selbstregistrierung — jeder Client wird hier angelegt, bevor jemand ihn verwenden kann.
        </p>
    </div>

    @if ($createdClientId)
        <div class="p-4 rounded-2xl bg-calm-50 border border-calm-200 space-y-1">
            <p class="text-sm font-medium text-calm-800">Client angelegt. Client-ID für die Konfiguration im KI-Client:</p>
            <code class="block text-xs bg-white border border-calm-200 rounded-lg p-2 break-all">{{ $createdClientId }}</code>
            <p class="text-xs text-calm-700">Kein Client-Secret (öffentlicher Client mit PKCE) — es muss nirgends geheim gehalten werden.</p>
            <button wire:click="dismissCreatedClientId" class="mt-1 text-xs text-calm-700 underline">Schließen</button>
        </div>
    @endif

    <div class="bg-white border border-slatecalm-200 rounded-2xl p-4 space-y-3">
        <div class="flex gap-2">
            <input type="text" wire:model="newClientName" placeholder="Name des Clients (z. B. &quot;Claude Desktop — Team Support&quot;)"
                   class="flex-1 border border-slatecalm-200 rounded-xl px-3 py-2 text-sm">
        </div>
        @error('newClientName') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

        <label class="block text-xs font-medium text-slate-600">Redirect-URIs (eine pro Zeile, vom Client vorgegeben)
            <textarea wire:model="newRedirectUris" rows="2" placeholder="https://claude.ai/api/mcp/auth_callback"
                      class="w-full mt-1 border border-slatecalm-200 rounded-xl px-3 py-2 text-sm font-mono"></textarea>
        </label>
        @error('newRedirectUris') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

        <button wire:click="createClient" class="px-4 py-2 bg-calm-600 hover:bg-calm-700 text-white rounded-xl text-sm font-medium">Anlegen</button>
    </div>

    <div class="bg-white border border-slatecalm-200 rounded-2xl divide-y divide-slatecalm-200">
        @forelse ($clients as $client)
            <div wire:key="client-{{ $client->id }}" class="p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="font-medium text-slatecalm-900">{{ $client->name }}</p>
                        <p class="text-xs text-slate-500">
                            {{ $client->revoked ? 'Widerrufen' : 'Aktiv' }} ·
                            Redirect: {{ collect($client->redirect_uris)->join(', ') }}
                        </p>
                        <p class="text-xs text-slate-500 font-mono">{{ $client->id }}</p>
                    </div>
                    @if (! $client->revoked)
                        <button wire:click="revokeClient('{{ $client->id }}')" data-confirm-label="Widerrufen" data-confirm-danger wire:confirm="Client „{{ $client->name }}“ wirklich widerrufen? Alle damit verbundenen Anmeldungen enden sofort."
                                class="text-xs px-3 py-1.5 rounded-lg font-medium bg-red-50 text-red-700 hover:bg-red-100 shrink-0">Widerrufen</button>
                    @endif
                </div>
            </div>
        @empty
            <p class="p-4 text-sm text-slate-500">Noch kein Client angelegt.</p>
        @endforelse
    </div>
</div>
