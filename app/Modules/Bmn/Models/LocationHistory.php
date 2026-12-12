<?php

namespace App\Modules\Bmn\Models;

use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu perpindahan lokasi. from_location_id null = penempatan pertama.
 *
 * @property int $id
 * @property int $item_id
 * @property int|null $from_location_id
 * @property int $to_location_id
 * @property Carbon $moved_at
 * @property int|null $moved_by
 * @property string|null $notes
 * @property-read Location|null $fromLocation
 * @property-read Location $toLocation
 */
#[Table('bmn_location_histories')]
#[Fillable(['item_id', 'from_location_id', 'to_location_id', 'moved_at', 'moved_by', 'notes'])]
class LocationHistory extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['moved_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Riwayat lokasi tidak boleh dihapus.'));
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    /**
     * @return BelongsTo<Location, $this>
     */
    public function toLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
