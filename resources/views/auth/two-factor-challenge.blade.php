<x-layouts.app title="Anmeldung bestätigen" body-class="flex items-center justify-center px-4" :scripts="false">
    <div class="w-full max-w-sm bg-white border border-slatecalm-200 rounded-2xl p-8 shadow-sm">
        <h1 class="text-lg font-semibold text-slatecalm-900 mb-2">Zwei-Faktor-Bestätigung</h1>
        <p class="text-sm text-slate-500 mb-6">Code aus Ihrer Authenticator-App oder einen Wiederherstellungscode eingeben.</p>

        @if ($errors->any())
            <div role="alert" class="mb-4 text-sm text-red-600">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="text-xs font-medium text-slate-600">Authentifizierungscode</label>
                <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus
                       data-autosubmit-digits="6" aria-describedby="code-hint"
                       class="w-full mt-1 border border-slatecalm-200 rounded-xl px-3 py-2 text-sm">
                <p id="code-hint" class="mt-1 text-xs text-slate-500">Wird nach 6 Ziffern automatisch gesendet.</p>
            </div>
            <div>
                <label for="recovery_code" class="text-xs font-medium text-slate-600">oder Wiederherstellungscode</label>
                <input id="recovery_code" name="recovery_code" autocomplete="off"
                       class="w-full mt-1 border border-slatecalm-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 bg-calm-600 hover:bg-calm-700 text-white font-medium rounded-xl text-sm">Anmelden</button>
        </form>
    </div>

    {{-- Inline, weil diese Seite ohne app.js läuft. Sendet ab, sobald der Code vollständig ist. --}}
    <script>
        (() => {
            const input = document.querySelector('[data-autosubmit-digits]');
            const pattern = new RegExp(`^\\d{${input.dataset.autosubmitDigits}}$`);
            let sending = false;

            input.addEventListener('input', () => {
                // Eingefügte Codes kommen oft als "123 456".
                const code = input.value.replace(/\s/g, '');
                if (!sending && pattern.test(code)) {
                    input.value = code;
                    input.form.requestSubmit();
                }
            });

            // Enter oder Klick direkt nach dem automatischen Absenden darf den Code nicht zweimal schicken.
            input.form.addEventListener('submit', (event) => {
                if (sending) event.preventDefault();
                sending = true;
                // Wird die Anfrage abgebrochen (Esc), darf der Knopf nicht tot bleiben.
                setTimeout(() => { sending = false; }, 10000);
            });

            // Nach "Zurück" stellt der Browser die Seite samt Skriptzustand wieder her.
            // Nur bei "persisted": pageshow feuert auch beim ersten Laden.
            window.addEventListener('pageshow', (event) => { if (event.persisted) sending = false; });
        })();
    </script>
</x-layouts.app>
