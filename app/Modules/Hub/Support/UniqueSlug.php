<?php

namespace App\Modules\Hub\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Membuat slug unik untuk sebuah model (termasuk baris yang dihapus lunak,
 * agar slug lama tidak dipakai ulang dan tautan QR lama tidak salah arah).
 */
final class UniqueSlug
{
    /**
     * @param  class-string<Model>  $model
     */
    public static function for(string $model, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'item';
        $base = Str::limit($base, 100, '');
        $slug = $base;
        $suffix = 2;

        while (self::exists($model, $slug, $ignoreId)) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @param  class-string<Model>  $model
     */
    private static function exists(string $model, string $slug, ?int $ignoreId): bool
    {
        $query = $model::query()->where('slug', $slug);

        if (method_exists($model, 'bootSoftDeletes')) {
            $query->withoutGlobalScopes();
        }

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }
}
