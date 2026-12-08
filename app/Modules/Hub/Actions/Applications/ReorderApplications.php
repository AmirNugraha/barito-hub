<?php

namespace App\Modules\Hub\Actions\Applications;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ReorderApplications
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    /**
     * @param  array<int, int|string>  $orderedIds  ID aplikasi milik layanan ini, sesuai urutan baru
     */
    public function __invoke(User $actor, Service $service, array $orderedIds): void
    {
        Gate::forUser($actor)->authorize('update', $service);

        $orderedIds = array_values(array_map(intval(...), $orderedIds));

        DB::transaction(function () use ($service, $orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                $service->applications()->withTrashed()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        $this->events->record('application.reordered', 'hub', EventOutcome::Success, $service, $actor, [
            'order' => $orderedIds,
        ]);
        $this->catalog->flush();
    }
}
