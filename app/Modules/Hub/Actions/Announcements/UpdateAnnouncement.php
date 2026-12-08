<?php

namespace App\Modules\Hub\Actions\Announcements;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\AnnouncementData;
use App\Modules\Hub\Models\Announcement;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

final class UpdateAnnouncement
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Announcement $announcement, AnnouncementData $data): Announcement
    {
        Gate::forUser($actor)->authorize('update', $announcement);
        AnnouncementTarget::authorize($actor, $data->serviceId);

        $announcement->fill($data->toAttributes());
        $changed = array_keys($announcement->getDirty());
        $announcement->save();

        $this->events->record('announcement.updated', 'hub', EventOutcome::Success, $announcement, $actor, [
            'changed_fields' => $changed,
        ]);
        $this->catalog->flush();

        return $announcement;
    }
}
