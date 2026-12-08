<?php

namespace App\Modules\Hub\Actions\Applications;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\ApplicationData;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Support\UniqueSlug;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengubah aplikasi. Perubahan aturan akses (inherit_access dan aturan
 * sendiri) hanya untuk administrator.
 */
final class UpdateApplication
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    public function __invoke(User $actor, Application $application, ApplicationData $data): Application
    {
        Gate::forUser($actor)->authorize('update', $application);

        $attributes = [
            'name' => $data->name,
            'description' => $data->description,
            'url' => $data->url,
            'owner_unit' => $data->ownerUnit,
            'is_active' => $data->isActive,
        ];

        if ($actor->isAdministrator() && $data->slug !== null && $data->slug !== $application->slug) {
            $attributes['slug'] = UniqueSlug::for(Application::class, $data->slug, $application->id);
        }

        if ($data->changesAccess()) {
            Gate::forUser($actor)->authorize('manageAccess', $application);

            $attributes['inherit_access'] = $data->inheritAccess;

            if ($data->access !== null) {
                $attributes = [...$attributes, ...$data->access->toAttributes()];
            }
        }

        $application->fill($attributes);
        $changed = array_keys($application->getDirty());
        $application->save();

        $this->events->record('application.updated', 'hub', EventOutcome::Success, $application, $actor, [
            'changed_fields' => $changed,
        ]);

        if (array_intersect($changed, ['inherit_access', 'requires_login', 'network_scope', 'allowed_roles', 'allowed_units']) !== []) {
            $this->events->record('application.access_changed', 'hub', EventOutcome::Success, $application, $actor, [
                'inherit_access' => $application->inherit_access,
                'effective' => $application->effectiveAccess()->toAttributes(),
            ]);
        }

        $this->catalog->flush();

        return $application;
    }
}
