<?php

namespace App\Modules\Hub\Actions\Applications;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Models\Application;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

final class DeleteApplication
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Application $application): void
    {
        Gate::forUser($actor)->authorize('delete', $application);

        $application->delete();

        $this->events->record('application.deleted', 'hub', EventOutcome::Success, $application, $actor, [
            'slug' => $application->slug,
        ]);
        $this->catalog->flush();
    }
}
