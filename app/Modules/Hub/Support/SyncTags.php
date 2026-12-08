<?php

namespace App\Modules\Hub\Support;

use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Models\Tag;
use Illuminate\Support\Str;

/**
 * Menyamakan tag layanan dengan daftar nama; tag baru dibuat otomatis.
 */
final class SyncTags
{
    /**
     * @param  list<string>  $names
     */
    public function __invoke(Service $service, array $names): void
    {
        $ids = [];

        foreach ($names as $name) {
            $slug = Str::slug($name);

            if ($slug === '') {
                continue;
            }

            $ids[] = Tag::query()->firstOrCreate(['slug' => $slug], ['name' => Str::limit($name, 60, '')])->id;
        }

        $service->tags()->sync(array_values(array_unique($ids)));
    }
}
