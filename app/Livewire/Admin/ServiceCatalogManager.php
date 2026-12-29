<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\ServiceCatalogItem;
use App\Models\Setting;
use App\Models\Team;
use App\Services\ModuleAccess;
use App\Services\ServiceCatalogService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class ServiceCatalogManager extends Component
{
    public int $team_id = 0;

    public string $name = '';

    public string $description = '';

    public ?int $freeRequestTeamId = null;

    public function mount(): void
    {
        Gate::authorize('service_catalog.manage');

        $this->freeRequestTeamId = ServiceCatalogService::freeRequestTeam()?->id ?? 0;
    }

    public function updatedFreeRequestTeamId(): void
    {
        Gate::authorize('service_catalog.manage');
        $this->validate(['freeRequestTeamId' => $this->freeRequestTeamId ? ['exists:teams,id'] : ['nullable']]);

        Setting::write(ServiceCatalogService::FREE_REQUEST_TEAM_KEY, $this->freeRequestTeamId ? (string) $this->freeRequestTeamId : null);
        AuditLog::record('portal.free_request_team_changed', auth()->user(), null);
    }

    public function create(): void
    {
        Gate::authorize('service_catalog.manage');
        abort_unless($this->catalogEnabled(), 404);

        $data = $this->validate([
            'team_id' => ['required', 'exists:teams,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        ServiceCatalogItem::query()->create($data);

        $this->reset(['name', 'description']);
    }

    public function toggleActive(int $itemId): void
    {
        Gate::authorize('service_catalog.manage');
        abort_unless($this->catalogEnabled(), 404);

        $item = ServiceCatalogItem::query()->findOrFail($itemId);
        $item->update(['active' => ! $item->active]);
    }

    private function catalogEnabled(): bool
    {
        return app(ModuleAccess::class)->allows(auth()->user(), 'service-catalog');
    }

    public function render()
    {
        return view('livewire.admin.service-catalog-manager', [
            'catalogEnabled' => $this->catalogEnabled(),
            'items' => ServiceCatalogItem::query()->with('team')->latest()->get(),
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }
}
