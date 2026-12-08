<?php

namespace App\Modules\Hub\Catalog;

use App\Modules\Hub\Enums\ServiceIcon;
use App\Modules\Hub\Models\Announcement;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Membaca katalog publik: layanan aktif urut sort_order, aplikasi aktif, tag,
 * dan pengumuman yang sedang berlaku. Hasilnya di-cache 10 menit dalam bentuk
 * array (cache tidak menyimpan objek), lalu diubah kembali menjadi DTO.
 */
final class CatalogRepository
{
    public function __construct(private readonly CatalogCache $cache) {}

    /**
     * @return list<CatalogService>
     */
    public function services(): array
    {
        return array_values(array_map(
            CatalogService::fromArray(...),
            $this->cache->remember(fn (): array => $this->load()),
        ));
    }

    /**
     * @return list<CatalogService>
     */
    public function search(string $term): array
    {
        $services = $this->services();

        if (trim($term) === '') {
            return $services;
        }

        return array_values(array_filter($services, fn (CatalogService $s): bool => $s->matches($term)));
    }

    public function find(string $slug): ?CatalogService
    {
        foreach ($this->services() as $service) {
            if ($service->slug === $slug) {
                return $service;
            }
        }

        return null;
    }

    /**
     * Pengumuman umum (tanpa layanan) yang sedang berlaku.
     *
     * @return list<CatalogAnnouncement>
     */
    public function generalAnnouncements(): array
    {
        return array_values(Announcement::query()
            ->current()
            ->whereNull('service_id')
            ->latest('starts_at')
            ->latest('id')
            ->get()
            ->map(fn (Announcement $a): CatalogAnnouncement => $this->announcement($a))
            ->all());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function load(): array
    {
        return Service::query()
            ->where('is_active', true)
            ->with([
                'applications' => fn (HasMany $q) => $q->where('is_active', true),
                'applications.service',
                'tags',
                'ownerUnit',
                'announcements' => fn (HasMany $q) => $q->current()->latest('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Service $service): array => $this->service($service)->toArray())
            ->values()
            ->all();
    }

    private function service(Service $service): CatalogService
    {
        $access = $service->accessRules();

        return new CatalogService(
            slug: $service->slug,
            name: $service->name,
            icon: ServiceIcon::componentFor($service->icon),
            shortDescription: $service->short_description,
            description: $service->description,
            contactName: $service->contact_name,
            contactPhone: $service->contact_phone,
            serviceHours: $service->service_hours,
            guideUrl: $service->guide_url,
            ownerUnitName: $service->ownerUnit?->name,
            requiresLogin: $access->requiresLogin,
            officeOnly: $access->isOfficeOnly(),
            tags: $service->tags->pluck('name')->values()->all(),
            applications: $service->applications->map(fn (Application $app): CatalogApplication => new CatalogApplication(
                slug: $app->slug,
                name: $app->name,
                description: $app->description,
                ownerUnit: $app->owner_unit,
                requiresLogin: $app->effectiveAccess()->requiresLogin,
                officeOnly: $app->effectiveAccess()->isOfficeOnly(),
            ))->values()->all(),
            announcements: $service->announcements->map(fn (Announcement $a): CatalogAnnouncement => $this->announcement($a))->values()->all(),
        );
    }

    private function announcement(Announcement $announcement): CatalogAnnouncement
    {
        return new CatalogAnnouncement(
            title: $announcement->title,
            body: $announcement->body,
            level: $announcement->level->value,
            endsAt: $announcement->ends_at?->translatedFormat('j F Y H.i'),
        );
    }
}
