<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengubah aturan akses layanan. Hanya administrator.
 */
final class UpdateServiceAccess
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Service $service, AccessRules $access): Service
    {
        Gate::forUser($actor)->authorize('manageAccess', $service);

        $before = $service->accessRules()->toAttributes();
        $service->update($access->toAttributes());

        $this->events->record('service.access_changed', 'hub', EventOutcome::Success, $service, $actor, [
            'before' => $before,
            'after' => $access->toAttributes(),
        ]);
        $this->catalog->flush();

        return $service;
    }
}
