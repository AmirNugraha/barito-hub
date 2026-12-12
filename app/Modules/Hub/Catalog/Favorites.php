<?php

namespace App\Modules\Hub\Catalog;

use App\Modules\Hub\Models\ServiceFavorite;
use App\Shared\Models\User;

/**
 * Slug layanan favorit seorang pegawai, urut waktu disematkan. Tidak
 * di-cache karena berbeda per pengguna dan sangat ringan.
 */
final class Favorites
{
    /**
     * @return list<string>
     */
    public function slugsFor(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        /** @var list<string> $slugs */
        $slugs = ServiceFavorite::query()
            ->join('services', 'services.id', '=', 'service_favorites.service_id')
            ->where('service_favorites.user_id', $user->id)
            ->orderBy('service_favorites.created_at')
            ->orderBy('service_favorites.id')
            ->pluck('services.slug')
            ->all();

        return $slugs;
    }
}
