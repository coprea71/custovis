<?php

namespace App\Providers;

use App\Http\Middleware\EnsureCustomerIsActive;
use App\Http\Middleware\EnsureTwoFactorIsConfirmed;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ScopeTicketsToCustomer;
use App\Models\AiSetting;
use App\Models\Ticket;
use App\Observers\TicketObserver;
use App\Services\ModuleAccess;
use App\Support\Realtime;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Registrar as McpRegistrar;
use Laravel\Passport\Passport;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Scoped: module switches are read once per request, never across requests.
        $this->app->scoped(ModuleAccess::class);

        // Must run in register(), not boot(): PassportServiceProvider reads
        // this flag in its own boot() to decide whether to register the
        // /oauth/device* routes at all, and provider boot() order between
        // packages and the app is not guaranteed — register() always runs
        // for every provider before any provider's boot() does.
        Passport::$deviceCodeGrantEnabled = false;

        // Ebenfalls hier, nicht in boot(): PassportServiceProvider liest
        // config('passport.middleware') beim Registrieren seiner eigenen
        // Routen, selbst in seinem boot() — register() läuft garantiert vor
        // jedem boot(), unabhängig von der Provider-Reihenfolge.
        config(['passport.middleware' => [EnsureUserIsActive::class, EnsureTwoFactorIsConfirmed::class]]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keyed by the authenticated ApiClient, not the caller's IP — a
        // client behind a shared/proxied IP must not be throttled by
        // another client's traffic, and a client rotating IPs must not
        // escape its own limit.
        RateLimiter::for('api-tickets', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?? $request->ip());
        });

        // One bucket per API key across all MCP tools (13.md) — parallel calls
        // of a phone assistant cannot multiply their quota by switching tools.
        RateLimiter::for('mcp', function (Request $request) {
            return Limit::perMinute(60)->by('mcp|'.($request->user()?->id ?? $request->ip()));
        });
        RateLimiter::for('mcp-health', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // Before any reply is sent, the upload endpoint would accept 60 requests of 12 MB per minute.
        config([
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:10240'],
            'livewire.temporary_file_upload.middleware' => 'throttle:uploads',
        ]);

        // By account: the upload route knows no portal customer and would count per IP address.
        RateLimiter::for('uploads', function (Request $request) {
            $customer = Auth::guard('customer')->user();

            return Limit::perMinute(20)->by($customer ? 'customer:'.$customer->id : 'user:'.($request->user()?->id ?? $request->ip()));
        });

        Ticket::observe(TicketObserver::class);

        // Queued broadcasts to a Reverb server that does not exist would only pile up as failed jobs.
        if (config('broadcasting.default') === 'reverb' && ! Realtime::enabled()) {
            config(['broadcasting.default' => 'null']);
        }

        Blade::if('module', fn (string $slug) => app(ModuleAccess::class)->allows(auth('web')->user(), $slug));

        // Portal Livewire updates (/livewire/update) must stay customer-scoped too (10.md).
        Livewire::addPersistentMiddleware([ScopeTicketsToCustomer::class, EnsureCustomerIsActive::class, EnsureUserIsActive::class, EnsureTwoFactorIsConfirmed::class]);

        // One limiter per AI provider (6.md) — keeps a slow/rate-limited
        // provider from blocking queue workers for the others, and caps
        // spend velocity independent of the per-team budget check.
        foreach (AiSetting::PROVIDERS as $provider) {
            RateLimiter::for("ai-{$provider}", fn () => Limit::perMinute(20));
        }

        // OAuth-Anmeldung bestehender Nutzerkonten am MCP-Server (/mcp/user):
        // nur Authorization-Code mit PKCE, kurze Lebensdauer, keine
        // Geräte-/Passwort-/Client-Credentials-Flows. Scopes sind fein
        // benannt wie Spatie-Permissions; die Tools prüfen zusätzlich die
        // Permission selbst (Defense-in-Depth), Scopes allein entscheiden
        // nichts über Datenzugriff.
        Passport::tokensCan([
            McpRegistrar::OAUTH_SCOPE => 'Custovis-MCP-Server nutzen',
            'mcp:knowledgebase.read' => 'Wissensdatenbank durchsuchen',
        ]);
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(14));

        // Eigene Consent-Seite im Custovis-Design statt Passports generischer
        // Vorlage (resources/views/passport/authorize.blade.php).
        Passport::authorizationView('passport.authorize');
    }
}
