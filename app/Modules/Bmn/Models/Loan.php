<?php

namespace App\Modules\Bmn\Models;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Policies\LoanPolicy;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu peminjaman. Terbuka selama returned_at kosong; basis data menjamin
 * paling banyak satu pinjaman terbuka per barang (kolom generated open_item_id).
 *
 * @property int $id
 * @property int $item_id
 * @property int $borrower_id
 * @property string $purpose
 * @property Carbon $borrowed_at
 * @property Carbon $due_at
 * @property Carbon|null $returned_at
 * @property ItemCondition $condition_out
 * @property ItemCondition|null $condition_in
 * @property int $handled_by
 * @property int|null $returned_handled_by
 * @property-read Item $item
 * @property-read User $borrower
 */
#[Table('bmn_loans')]
#[UsePolicy(LoanPolicy::class)]
#[Fillable(['item_id', 'borrower_id', 'purpose', 'borrowed_at', 'due_at', 'returned_at', 'condition_out', 'condition_in', 'handled_by', 'returned_handled_by'])]
class Loan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'condition_out' => ItemCondition::class,
            'condition_in' => ItemCondition::class,
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Riwayat peminjaman tidak boleh dihapus.'));
    }

    public function isOpen(): bool
    {
        return $this->returned_at === null;
    }

    /**
     * @param  Builder<Loan>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('returned_at');
    }

    /**
     * Pinjaman terbuka yang melewati jatuh tempo (dashboard operator, S7).
     *
     * @param  Builder<Loan>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereNull('returned_at')->where('due_at', '<', now());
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
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
