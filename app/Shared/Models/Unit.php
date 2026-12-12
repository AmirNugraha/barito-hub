<?php

namespace App\Shared\Models;

use App\Shared\Enums\UnitType;
use App\Shared\Events\UnitChanged;
use App\Shared\Models\Concerns\HasPublicId;
use App\Shared\Policies\UnitPolicy;
use Database\Factories\UnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Unit kerja (seksi, subbagian, pimpinan). Diletakkan di Shared karena dirujuk
 * oleh semua modul (lihat docs/adr/0001-modular-monolith.md).
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property UnitType $type
 * @property int|null $head_user_id
 * @property bool $sees_all_units
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable(['code', 'name', 'type', 'head_user_id', 'sees_all_units', 'is_active', 'sort_order'])]
#[UseFactory(UnitFactory::class)]
#[UsePolicy(UnitPolicy::class)]
class Unit extends Model
{
    /** @use HasFactory<UnitFactory> */
    use HasFactory, HasPublicId, LogsActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => UnitType::class,
            'sees_all_units' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (Unit $unit) => UnitChanged::dispatch($unit, 'created'));

        static::updated(fn (Unit $unit) => UnitChanged::dispatch(
            $unit,
            'updated',
            array_values(array_diff(array_keys($unit->getChanges()), ['updated_at'])),
        ));

        static::deleted(fn (Unit $unit) => UnitChanged::dispatch($unit, 'deleted'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('unit')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
