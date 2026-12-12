<?php

namespace App\Modules\Hub\Models;

use App\Modules\Hub\Enums\AnnouncementLevel;
use App\Modules\Hub\Policies\AnnouncementPolicy;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Banner pengumuman. service_id kosong = pengumuman umum di beranda.
 *
 * @property int $id
 * @property int|null $service_id
 * @property string $title
 * @property string|null $body
 * @property AnnouncementLevel $level
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 * @property-read Service|null $service
 */
#[Fillable(['service_id', 'title', 'body', 'level', 'starts_at', 'ends_at', 'is_active'])]
#[UseFactory(AnnouncementFactory::class)]
#[UsePolicy(AnnouncementPolicy::class)]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => AnnouncementLevel::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Pengumuman aktif yang sedang berlaku pada waktu tertentu.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeCurrent(Builder $query, ?Carbon $at = null): void
    {
        $at ??= now();

        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $at));
    }
}
