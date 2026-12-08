<?php

namespace App\Modules\Hub\Actions\Announcements;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\AnnouncementData;
use App\Modules\Hub\Models\Announcement;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

final class CreateAnnouncement
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, AnnouncementData $data): Announcement
    {
        Gate::forUser($actor)->authorize('create', Announcement::class);
        AnnouncementTarget::authorize($actor, $data->serviceId);

        $announcement = Announcement::query()->create($data->toAttributes());

        $this->events->record('announcement.created', 'hub', EventOutcome::Success, $announcement, $actor, [
            'service_id' => $data->serviceId,
            'level' => $data->level->value,
        ]);
        $this->catalog->flush();

        return $announcement;
    }
}
