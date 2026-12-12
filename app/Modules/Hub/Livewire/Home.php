<?php

namespace App\Modules\Hub\Livewire;

use App\Modules\Hub\Actions\Catalog\RecordCatalogVisit;
use App\Modules\Hub\Actions\Catalog\ToggleFavorite;
use App\Modules\Hub\Catalog\ApplicationHealth;
use App\Modules\Hub\Catalog\CatalogAnnouncement;
use App\Modules\Hub\Catalog\CatalogRepository;
use App\Modules\Hub\Catalog\CatalogService;
use App\Modules\Hub\Catalog\Favorites;
use App\Shared\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Beranda: kartu layanan, pengumuman umum, pencarian instan (F01, F02, F14),
 * favorit pegawai yang login (F16), dan titik status aplikasi (F12).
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

    public function toggleFavorite(string $slug, ToggleFavorite $toggle): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            $this->redirectRoute('login');

            return;
        }

        try {
            $toggle($user, $slug);
        } catch (ValidationException $exception) {
            $this->addError('favorite', $exception->validator->errors()->first());
        }
    }

    public function render(CatalogRepository $catalog, Favorites $favorites, ApplicationHealth $health): View
    {
        /** @var list<CatalogService> $services */
        $services = $catalog->search($this->search);
        /** @var list<CatalogAnnouncement> $announcements */
        $announcements = $catalog->generalAnnouncements();

        $user = auth()->user();
        $favoriteSlugs = $favorites->slugsFor($user instanceof User ? $user : null);
        $pinned = [];

        if ($this->search === '') {
            $bySlug = [];

            foreach ($catalog->services() as $service) {
                $bySlug[$service->slug] = $service;
            }

            foreach ($favoriteSlugs as $slug) {
                if (isset($bySlug[$slug])) {
                    $pinned[] = $bySlug[$slug];
                }
            }
        }

        $statuses = [];

        foreach ([...$services, ...$pinned] as $service) {
            $statuses[$service->slug] = $health->forService($service);
        }

        return view('hub::livewire.home', [
            'services' => $services,
            'announcements' => $announcements,
            'pinned' => $pinned,
            'favoriteSlugs' => $user instanceof User ? $favoriteSlugs : null,
            'statuses' => $statuses,
        ])->title(config('app.name'));
    }
}
