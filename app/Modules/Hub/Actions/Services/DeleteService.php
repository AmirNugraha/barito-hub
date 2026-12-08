<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Hapus lunak: layanan hilang dari katalog, statistik lama tetap utuh.
 */
final class DeleteService
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Service $service): void
    {
        Gate::forUser($actor)->authorize('delete', $service);

        $service->delete();

        $this->events->record('service.deleted', 'hub', EventOutcome::Success, $service, $actor, [
            'slug' => $service->slug,
        ]);
        $this->catalog->flush();
    }
}
