<?php

namespace App\Modules\Hub\Actions\Announcements;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Announcement;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

final class DeleteAnnouncement
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Announcement $announcement): void
    {
        Gate::forUser($actor)->authorize('delete', $announcement);

        $announcement->delete();

        $this->events->record('announcement.deleted', 'hub', EventOutcome::Success, $announcement, $actor, [
            'service_id' => $announcement->service_id,
        ]);
        $this->catalog->flush();
    }
}
