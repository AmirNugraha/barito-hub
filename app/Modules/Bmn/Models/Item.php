<?php

namespace App\Modules\Bmn\Models;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Policies\BmnPolicy;
use App\Shared\Models\Concerns\HasPublicId;
use App\Shared\Models\StoredFile;
use App\Shared\Models\Unit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Satu barang BMN. status diubah hanya lewat Action (pinjam, kembali,
 * perbaikan); location_id hanya lewat RegisterItem dan MoveItem agar riwayat
 * lokasi selalu lengkap.
 *
 * @property int $id
 * @property string|null $inventory_code
 * @property int $category_id
 * @property int $location_id
 * @property int $unit_id
 * @property string|null $asset_code
 * @property int|null $nup
 * @property string $name
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $serial_number
 * @property int|null $acquisition_year
 * @property ItemCondition $condition
 * @property ItemStatus $status
 * @property string|null $photo_file_id
 * @property string|null $notes
 * @property-read Category $category
 * @property-read Location $location
 * @property-read Unit $unit
 * @property-read Loan|null $openLoan
 */
#[Table('bmn_items')]
#[UsePolicy(BmnPolicy::class)]
#[Fillable([
    'inventory_code', 'category_id', 'location_id', 'unit_id', 'asset_code', 'nup', 'name', 'brand', 'model',
    'serial_number', 'acquisition_year', 'condition', 'status', 'photo_file_id', 'notes',
])]
class Item extends Model
{
    use HasPublicId, LogsActivity, SoftDeletes;

    public const CODE_PREFIX = 'BMN-';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nup' => 'integer',
            'acquisition_year' => 'integer',
            'condition' => ItemCondition::class,
            'status' => ItemStatus::class,
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Barang yang boleh dipinjam: tersedia dan tidak rusak berat.
     *
     * @param  Builder<Item>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', ItemStatus::Available)->where('condition', '!=', ItemCondition::MajorDamage);
    }

    public function isBorrowable(): bool
    {
        return $this->status === ItemStatus::Available && $this->condition !== ItemCondition::MajorDamage;
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'photo_file_id');
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'item_id');
    }

    /**
     * @return HasOne<Loan, $this>
     */
    public function openLoan(): HasOne
    {
        return $this->hasOne(Loan::class, 'item_id')->whereNull('returned_at');
    }

    /**
     * @return HasMany<Repair, $this>
     */
    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class, 'item_id');
    }

    /**
     * @return HasMany<LocationHistory, $this>
     */
    public function locationHistories(): HasMany
    {
        return $this->hasMany(LocationHistory::class, 'item_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('bmn')
            ->logOnly(['name', 'category_id', 'location_id', 'unit_id', 'asset_code', 'nup', 'serial_number', 'condition', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
