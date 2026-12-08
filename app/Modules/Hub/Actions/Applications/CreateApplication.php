<?php

namespace App\Modules\Hub\Actions\Applications;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\ApplicationData;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Support\UniqueSlug;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

final class CreateApplication
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
    ) {}

    /**
     * Aplikasi baru mewarisi aturan akses layanan, kecuali administrator
     * menetapkan aturan sendiri.
     */
    public function __invoke(User $actor, Service $service, ApplicationData $data): Application
    {
        Gate::forUser($actor)->authorize('update', $service);

        if ($data->changesAccess() && ! $actor->isAdministrator()) {
            throw new AuthorizationException(__('hub.applications.errors.access_admin_only'));
        }

        $attributes = [
            'service_id' => $service->id,
            'name' => $data->name,
            'slug' => UniqueSlug::for(Application::class, $data->slug ?? $data->name),
            'description' => $data->description,
            'url' => $data->url,
            'owner_unit' => $data->ownerUnit,
            'is_active' => $data->isActive,
            'inherit_access' => $data->inheritAccess ?? true,
            'sort_order' => (int) $service->applications()->withTrashed()->max('sort_order') + 1,
        ];

        if ($data->access !== null) {
            $attributes = [...$attributes, ...$data->access->toAttributes()];
        }

        $application = Application::query()->create($attributes);

        $this->events->record('application.created', 'hub', EventOutcome::Success, $application, $actor, [
            'service_id' => $service->id,
            'slug' => $application->slug,
        ]);
        $this->catalog->flush();

        return $application;
    }
}
