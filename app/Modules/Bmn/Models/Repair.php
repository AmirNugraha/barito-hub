<?php

namespace App\Modules\Bmn\Models;

use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Policies\RepairPolicy;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu perbaikan barang. Paling banyak satu perbaikan terbuka (dilaporkan atau
 * dikerjakan) per barang, dijamin kolom generated open_item_id.
 *
 * @property int $id
 * @property int $item_id
 * @property Carbon $reported_at
 * @property int $reported_by
 * @property string $problem
 * @property string|null $action_taken
 * @property string|null $technician_or_vendor
 * @property string|null $cost
 * @property Carbon|null $finished_at
 * @property RepairStatus $status
 * @property-read Item $item
 */
#[Table('bmn_repairs')]
#[UsePolicy(RepairPolicy::class)]
#[Fillable(['item_id', 'reported_at', 'reported_by', 'problem', 'action_taken', 'technician_or_vendor', 'cost', 'finished_at', 'status'])]
class Repair extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'finished_at' => 'datetime',
            'cost' => 'decimal:2',
            'status' => RepairStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Riwayat perbaikan tidak boleh dihapus.'));
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
