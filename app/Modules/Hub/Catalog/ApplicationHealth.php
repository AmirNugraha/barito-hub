<?php

namespace App\Modules\Hub\Catalog;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;

/**
 * Status terbaru aplikasi yang ditandai "Cek status", untuk titik status di
 * kartu katalog (F12). Hanya slug dan naik/turun; URL tidak pernah ikut.
 * Hasil yang lebih tua dari fresh_minutes tidak ditampilkan (cek berhenti
 * atau cron mati). Di-cache 60 detik, terpisah dari cache katalog.
 */
final class ApplicationHealth
{
    public const UP = 'up';

    public const DOWN = 'down';

    private const KEY = 'catalog.health';

    public function __construct(private readonly Repository $cache) {}

    /**
     * @return array<string, string> slug aplikasi => up|down
     */
    public function statuses(): array
    {
        /** @var array<string, string> $statuses */
        $statuses = $this->cache->remember(self::KEY, 60, fn (): array => $this->load());

        return $statuses;
    }

    /**
     * Status satu layanan: turun bila ada aplikasinya yang turun, naik bila
     * semua aplikasi yang dicek naik, null bila tidak ada yang dicek.
     */
    public function forService(CatalogService $service): ?string
    {
        $statuses = $this->statuses();
        $found = [];

        foreach ($service->applications as $application) {
            if (isset($statuses[$application->slug])) {
                $found[] = $statuses[$application->slug];
            }
        }

        if ($found === []) {
            return null;
        }

        return in_array(self::DOWN, $found, true) ? self::DOWN : self::UP;
    }

    public function forApplication(CatalogApplication $application): ?string
    {
        return $this->statuses()[$application->slug] ?? null;
    }

    public function flush(): void
    {
        $this->cache->forget(self::KEY);
    }

    /**
     * @return array<string, string>
     */
    private function load(): array
    {
        $since = now()->subMinutes((int) config('hub.health_check.fresh_minutes', 15));

        $latest = DB::table('health_checks')
            ->selectRaw('application_id, MAX(id) as id')
            ->where('checked_at', '>=', $since)
            ->groupBy('application_id');

        return DB::table('health_checks')
            ->joinSub($latest, 'latest', 'latest.id', '=', 'health_checks.id')
            ->join('applications', 'applications.id', '=', 'health_checks.application_id')
            ->where('applications.health_check_enabled', true)
            ->whereNull('applications.deleted_at')
            ->pluck('health_checks.is_up', 'applications.slug')
            ->map(fn (mixed $isUp): string => (bool) $isUp ? self::UP : self::DOWN)
            ->all();
    }
}
