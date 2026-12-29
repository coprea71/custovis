{{-- First steps after installation; disappears once every step is done. --}}
@can('system.maintain')
    @php($open = array_intersect_key(\App\Support\SetupChecklist::openSteps(), \App\Support\AdminNavigation::for(auth()->user())))
    @if ($open !== [])
        <section class="mx-4 md:mx-auto md:max-w-5xl mt-4 rounded-2xl border border-calm-200 bg-white p-4 text-sm" aria-label="Einrichtung">
            <h2 class="font-semibold text-slatecalm-900">Einrichtung abschließen</h2>
            <ul class="mt-2 space-y-1">
                @foreach ($open as $route => $text)
                    <li><a href="{{ route($route) }}" class="text-calm-700 underline">{{ $text }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif
@endcan
