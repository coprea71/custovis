<x-layouts.app title="Zugriff erlauben" :scripts="false">
    <main class="max-w-md mx-auto px-4 py-10">
        <section class="bg-white border border-slatecalm-200 rounded-2xl p-6 space-y-4">
            <h1 class="text-xl font-semibold text-slatecalm-900">Zugriff erlauben?</h1>
            <p class="text-sm text-slate-600">
                <strong>{{ $client->name }}</strong> möchte sich mit Ihrem Konto
                ({{ $user->email }}) am persönlichen MCP-Zugang anmelden.
            </p>

            @if (count($scopes) > 0)
                <ul class="text-sm text-slate-700 space-y-1">
                    @foreach ($scopes as $scope)
                        <li class="flex gap-2"><span class="text-calm-600">✓</span> {{ $scope->description }}</li>
                    @endforeach
                </ul>
            @endif

            <p class="text-xs text-slate-400">Tickets und Kontaktdaten von Kunden sind hiervon nie betroffen. Sie können die Erlaubnis jederzeit unter Kontosicherheit → Verbundene Apps widerrufen.</p>

            <div class="flex gap-2">
                <form method="POST" action="{{ route('passport.authorizations.approve') }}">
                    @csrf
                    <input type="hidden" name="state" value="{{ $request->state }}">
                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button class="px-4 py-2 bg-calm-600 hover:bg-calm-700 text-white rounded-xl text-sm font-medium">Erlauben</button>
                </form>
                <form method="POST" action="{{ route('passport.authorizations.deny') }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="state" value="{{ $request->state }}">
                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                    <input type="hidden" name="auth_token" value="{{ $authToken }}">
                    <button class="px-4 py-2 bg-slatecalm-100 text-slate-700 rounded-xl text-sm font-medium">Ablehnen</button>
                </form>
            </div>
        </section>
    </main>
</x-layouts.app>
