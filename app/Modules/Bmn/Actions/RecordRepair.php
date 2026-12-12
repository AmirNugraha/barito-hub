<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\RepairData;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Repair;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Melaporkan kerusakan: perbaikan baru berstatus dilaporkan dan barang menjadi
 * diperbaiki, sehingga tidak bisa dipinjam (AC10). Barang yang sedang dipinjam
 * harus dikembalikan dulu.
 */
final class RecordRepair
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Item $item, RepairData $data): Repair
    {
        Gate::forUser($operator)->authorize('repair', $item);

        [$repair, $locked] = DB::transaction(function () use ($operator, $item, $data): array {
            /** @var Item $locked */
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);

            if (Repair::query()->where('item_id', $locked->id)->whereIn('status', [RepairStatus::Reported, RepairStatus::InProgress])->exists()) {
                throw ValidationException::withMessages(['item' => __('bmn.errors.repair_open')]);
            }

            if ($locked->status !== ItemStatus::Available) {
                throw ValidationException::withMessages(['item' => __('bmn.errors.cannot_repair', [
                    'code' => $locked->inventory_code,
                    'status' => $locked->status->label(),
                ])]);
            }

            $repair = Repair::query()->create([
                'item_id' => $locked->id,
                'reported_at' => now(),
                'reported_by' => $operator->id,
                'problem' => $data->problem,
                'technician_or_vendor' => $data->technicianOrVendor,
                'status' => RepairStatus::Reported,
            ]);
            $locked->update(['status' => ItemStatus::UnderRepair]);

            return [$repair, $locked];
        });

        // Uraian kerusakan tidak dicatat ke app_events.
        $this->events->record('bmn.repair.created', 'bmn', EventOutcome::Success, $repair, $operator, [
            'inventory_code' => $locked->inventory_code,
            'unit_id' => $locked->unit_id,
        ]);

        return $repair;
    }
}
