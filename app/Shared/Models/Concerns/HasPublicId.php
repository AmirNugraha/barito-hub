<?php

namespace App\Shared\Models\Concerns;

use App\Shared\Support\PublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Mengisi kolom public_id (ULID) saat record dibuat. Kolom ini sengaja tidak
 * fillable dan tidak pernah berubah, agar URL yang sudah dibagikan tetap sah.
 *
 * @property string $public_id
 */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->getAttribute('public_id'))) {
                $model->setAttribute('public_id', PublicId::generate());
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('public_id') && filled($model->getOriginal('public_id'))) {
                $model->setAttribute('public_id', $model->getOriginal('public_id'));
            }
        });
    }

    /**
     * Kunci URL: route() dan getUrl() Filament membentuk alamat dari
     * getRouteKey(), sehingga semua URL record memakai ULID.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWherePublicId(Builder $query, string $publicId): Builder
    {
        return $query->where($this->qualifyColumn('public_id'), PublicId::isValid($publicId) ? $publicId : '');
    }
}
