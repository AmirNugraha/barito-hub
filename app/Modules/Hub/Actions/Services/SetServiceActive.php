<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengaktifkan atau menonaktifkan layanan di katalog. Hanya administrator.
 */
final class SetServiceActive
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Service $service, bool $active): void
    {
        Gate::forUser($actor)->authorize('delete', $service);

        if ($service->is_active === $active) {
            return;
        }

        $service->update(['is_active' => $active]);

        $this->events->record($active ? 'service.activated' : 'service.deactivated', 'hub', EventOutcome::Success, $service, $actor);
        $this->catalog->flush();
    }
}
