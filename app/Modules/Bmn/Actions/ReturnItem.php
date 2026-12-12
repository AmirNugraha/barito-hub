<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat pengembalian (AC10): returned_at terisi, kondisi barang mengikuti
 * kondisi saat kembali, dan status kembali tersedia.
 */
final class ReturnItem
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Item $item, ItemCondition $conditionIn): Loan
    {
        Gate::forUser($operator)->authorize('returnLoan', $item);

        [$loan, $locked] = DB::transaction(function () use ($operator, $item, $conditionIn): array {
            /** @var Item $locked */
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);
            $loan = Loan::query()->open()->where('item_id', $locked->id)->lockForUpdate()->first();

            if ($loan === null) {
                throw ValidationException::withMessages(['item' => __('bmn.errors.no_open_loan')]);
            }

            $loan->update([
                'returned_at' => now(),
                'condition_in' => $conditionIn,
                'returned_handled_by' => $operator->id,
            ]);
            $locked->update(['status' => ItemStatus::Available, 'condition' => $conditionIn]);

            return [$loan, $locked];
        });

        $this->events->record('bmn.loan.returned', 'bmn', EventOutcome::Success, $loan, $operator, [
            'inventory_code' => $locked->inventory_code,
            'unit_id' => $locked->unit_id,
            'condition_in' => $conditionIn->value,
            'late' => $loan->returned_at !== null && $loan->returned_at->greaterThan($loan->due_at),
        ]);

        return $loan;
    }
}
