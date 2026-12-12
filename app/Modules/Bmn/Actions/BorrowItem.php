<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\LoanData;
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
 * Mencatat peminjaman (AC10). Barang yang dipinjam, diperbaiki, tidak aktif,
 * atau rusak berat ditolak. Baris barang dikunci selama transaksi; indeks unik
 * open_item_id menjadi pengaman terakhir terhadap pinjaman ganda.
 */
final class BorrowItem
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Item $item, LoanData $data): Loan
    {
        Gate::forUser($operator)->authorize('borrow', $item);

        [$loan, $locked] = DB::transaction(function () use ($operator, $item, $data): array {
            /** @var Item $locked */
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);

            if (! $locked->isBorrowable()) {
                throw ValidationException::withMessages(['item' => __('bmn.errors.not_borrowable', [
                    'code' => $locked->inventory_code,
                    'status' => $locked->status->label(),
                    'condition' => $locked->condition->label(),
                ])]);
            }

            $loan = Loan::query()->create([
                'item_id' => $locked->id,
                'borrower_id' => $data->borrowerId,
                'purpose' => $data->purpose,
                'borrowed_at' => now(),
                'due_at' => $data->dueAt,
                'condition_out' => $locked->condition,
                'handled_by' => $operator->id,
            ]);
            $locked->update(['status' => ItemStatus::Borrowed]);

            return [$loan, $locked];
        });

        // Keperluan peminjaman tidak dicatat ke app_events.
        $this->events->record('bmn.loan.created', 'bmn', EventOutcome::Success, $loan, $operator, [
            'inventory_code' => $locked->inventory_code,
            'unit_id' => $locked->unit_id,
            'borrower_id' => $loan->borrower_id,
            'due_at' => $loan->due_at->toIso8601String(),
        ]);

        return $loan;
    }
}
