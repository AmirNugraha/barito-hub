<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Settings\AccessDefaultSettings;
use App\Modules\Hub\Support\SyncTags;
use App\Modules\Hub\Support\UniqueSlug;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CreateService
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
        private readonly SyncTags $syncTags,
        private readonly AccessDefaultSettings $defaults,
    ) {}

    /**
     * Layanan baru memakai aturan akses bawaan dari Pengaturan > Akses bawaan
     * kecuali administrator memberikan aturan lain (AC05).
     */
    public function __invoke(User $actor, ServiceData $data, ?AccessRules $access = null): Service
    {
        Gate::forUser($actor)->authorize('create', Service::class);

        $access ??= new AccessRules(
            requiresLogin: $this->defaults->requires_login,
            networkScope: NetworkScope::tryFrom($this->defaults->network_scope) ?? NetworkScope::Anywhere,
        );

        $service = DB::transaction(function () use ($data, $access): Service {
            $service = Service::query()->create([
                ...$data->toAttributes(),
                ...$access->toAttributes(),
                'slug' => UniqueSlug::for(Service::class, $data->slug ?? $data->name),
                'sort_order' => (int) Service::query()->withTrashed()->max('sort_order') + 1,
            ]);

            ($this->syncTags)($service, $data->tags);

            return $service;
        });

        $this->events->record('service.created', 'hub', EventOutcome::Success, $service, $actor, [
            'slug' => $service->slug,
        ]);
        $this->catalog->flush();

        return $service;
    }
}
