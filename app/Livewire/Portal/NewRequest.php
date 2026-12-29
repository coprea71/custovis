<?php

namespace App\Livewire\Portal;

use App\Http\Requests\Portal\StoreServiceRequestRequest;
use App\Models\ServiceCatalogItem;
use App\Services\ModuleAccess;
use App\Services\ServiceCatalogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class NewRequest extends Component
{
    /** Every request creates a ticket and notifies the team. */
    public const MAX_PER_HOUR = 10;

    public ?int $service_catalog_item_id = null;

    public string $subject = '';

    public string $description = '';

    public function mount(): void
    {
        abort_unless(ServiceCatalogService::portalRequestsAvailable(), 404);

        if (ServiceCatalogService::freeRequestTeam() && $this->items()->isEmpty()) {
            $this->service_catalog_item_id = 0;
        }
    }

    public function submit(ServiceCatalogService $catalog): void
    {
        $customer = Auth::guard('customer')->user();
        $limiterKey = 'portal-request:'.$customer->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_PER_HOUR)) {
            $this->addError('description', 'Sie haben gerade viele Anfragen gestellt. Bitte versuchen Sie es später erneut.');

            return;
        }

        if ($this->service_catalog_item_id === 0 && ServiceCatalogService::freeRequestTeam()) {
            $data = $this->validate([
                'subject' => ['required', 'string', 'max:255'],
                'description' => ['required', 'string', 'max:10000'],
            ]);
            $ticket = $catalog->createFreeRequest($customer, $data['subject'], $data['description']);
        } else {
            abort_unless(app(ModuleAccess::class)->enabled('service-catalog') || $this->service_catalog_item_id === 0, 404);
            $data = $this->validate((new StoreServiceRequestRequest)->rules());
            $ticket = $catalog->createRequest(
                ServiceCatalogItem::query()->where('active', true)->findOrFail($data['service_catalog_item_id']),
                $customer->email,
                $customer->name,
                $customer,
                $data['description'],
            );
        }

        RateLimiter::hit($limiterKey, 3600);
        session()->flash('request-received', true);
        $this->redirectRoute('portal.tickets.show', $ticket);
    }

    public function render()
    {
        return view('livewire.portal.new-request', [
            'items' => $this->items(),
            'freeRequest' => ServiceCatalogService::freeRequestTeam() !== null,
        ]);
    }

    private function items(): Collection
    {
        return app(ModuleAccess::class)->enabled('service-catalog')
            ? ServiceCatalogItem::query()->where('active', true)->orderBy('name')->get()
            : new Collection;
    }
}
