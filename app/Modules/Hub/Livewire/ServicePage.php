<?php

namespace App\Modules\Hub\Livewire;

use App\Modules\Hub\Actions\Catalog\RecordCatalogVisit;
use App\Modules\Hub\Catalog\ApplicationHealth;
use App\Modules\Hub\Catalog\CatalogRepository;
use App\Modules\Hub\Catalog\CatalogService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Halaman layanan /layanan/{slug} (F05).
 */
#[Layout('hub::components.layouts.public')]
final class ServicePage extends Component
{
    public string $slug;

    public function mount(string $slug, CatalogRepository $catalog, RecordCatalogVisit $visits): void
    {
        abort_if($catalog->find($slug) === null, 404);

        $this->slug = $slug;
        $visits->service($slug);
    }

    public function render(CatalogRepository $catalog): View
    {
        $service = $catalog->find($this->slug);
        abort_if(! $service instanceof CatalogService, 404);

        return view('hub::livewire.service-page', ['service' => $service, 'health' => app(ApplicationHealth::class)])
            ->title($service->name.' · '.config('app.name'));
    }
}
