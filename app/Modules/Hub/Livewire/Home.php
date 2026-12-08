<?php

namespace App\Modules\Hub\Livewire;

use App\Modules\Hub\Actions\Catalog\RecordCatalogVisit;
use App\Modules\Hub\Catalog\CatalogAnnouncement;
use App\Modules\Hub\Catalog\CatalogRepository;
use App\Modules\Hub\Catalog\CatalogService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Beranda: kartu layanan, pengumuman umum, dan pencarian instan (F01, F02, F14).
 */
#[Layout('hub::components.layouts.public')]
final class Home extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(RecordCatalogVisit $visits): void
    {
        $visits->home();
    }

    public function render(CatalogRepository $catalog): View
    {
        /** @var list<CatalogService> $services */
        $services = $catalog->search($this->search);
        /** @var list<CatalogAnnouncement> $announcements */
        $announcements = $catalog->generalAnnouncements();

        return view('hub::livewire.home', [
            'services' => $services,
            'announcements' => $announcements,
        ])->title(config('app.name'));
    }
}
