<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

final class RestoreService
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Service $service): void
    {
        Gate::forUser($actor)->authorize('restore', $service);

        $service->restore();

        $this->events->record('service.restored', 'hub', EventOutcome::Success, $service, $actor, [
            'slug' => $service->slug,
        ]);
        $this->catalog->flush();
    }
}
