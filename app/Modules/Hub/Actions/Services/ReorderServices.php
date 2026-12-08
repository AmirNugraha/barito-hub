<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menyimpan urutan layanan hasil seret-urut di panel.
 */
final class ReorderServices
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    /**
     * @param  array<int, int|string>  $orderedIds  ID layanan sesuai urutan baru
     */
    public function __invoke(User $actor, array $orderedIds): void
    {
        Gate::forUser($actor)->authorize('reorder', Service::class);

        $orderedIds = array_values(array_map(intval(...), $orderedIds));

        DB::transaction(function () use ($orderedIds): void {
            foreach ($orderedIds as $index => $id) {
                Service::query()->withTrashed()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        $this->events->record('service.reordered', 'hub', EventOutcome::Success, actor: $actor, metadata: [
            'order' => $orderedIds,
        ]);
        $this->catalog->flush();
    }
}
