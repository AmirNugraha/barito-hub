<?php

namespace App\Modules\Hub\Catalog;

use Closure;
use Illuminate\Contracts\Cache\Repository;

/**
 * Cache katalog publik (10 menit). Dikosongkan oleh setiap Action yang
 * mengubah layanan, aplikasi, tag, atau pengumuman.
 */
final class CatalogCache
{
    public const KEY = 'hub.catalog.v1';

    public const TTL_SECONDS = 600;

    public function __construct(private readonly Repository $cache) {}

    /**
     * @param  Closure(): array<int, array<string, mixed>>  $resolver
     * @return array<int, array<string, mixed>>
     */
    public function remember(Closure $resolver): array
    {
        /** @var array<int, array<string, mixed>> */
        return $this->cache->remember(self::KEY, self::TTL_SECONDS, $resolver);
    }

    public function flush(): void
    {
        $this->cache->forget(self::KEY);
    }
}
