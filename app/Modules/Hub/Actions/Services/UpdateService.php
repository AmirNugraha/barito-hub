<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Support\SyncTags;
use App\Modules\Hub\Support\UniqueSlug;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengubah isi layanan. Kolom pengelolaan (slug, unit pemilik, aktif,
 * unggulan) hanya diterapkan bila pelaku administrator; operator hanya
 * mengubah isi (nama, deskripsi, kontak, jam layanan, panduan, tag).
 */
final class UpdateService
{
    private const ADMIN_ONLY = ['owner_unit_id', 'is_active', 'is_featured'];

    public function __construct(
        private readonly EventRecorder $events,
        private readonly CatalogCache $catalog,
        private readonly SyncTags $syncTags,
    ) {}

    public function __invoke(User $actor, Service $service, ServiceData $data): Service
    {
        Gate::forUser($actor)->authorize('update', $service);

        $attributes = $data->toAttributes();

        if ($actor->isAdministrator()) {
            if ($data->slug !== null && $data->slug !== $service->slug) {
                $attributes['slug'] = UniqueSlug::for(Service::class, $data->slug, $service->id);
            }
        } else {
            $attributes = array_diff_key($attributes, array_flip(self::ADMIN_ONLY));
        }

        $changed = DB::transaction(function () use ($service, $attributes, $data): array {
            $service->fill($attributes);
            $changed = array_keys($service->getDirty());
            $service->save();

            $before = $service->tags()->pluck('slug')->all();
            ($this->syncTags)($service, $data->tags);
            $after = $service->tags()->pluck('slug')->all();

            if ($before != $after) {
                $changed[] = 'tags';
            }

            return $changed;
        });

        $this->events->record('service.updated', 'hub', EventOutcome::Success, $service, $actor, [
            'changed_fields' => $changed,
        ]);
        $this->catalog->flush();

        return $service;
    }
}
