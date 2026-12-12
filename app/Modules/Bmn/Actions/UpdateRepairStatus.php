<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\RepairProgressData;
use App\Modules\Bmn\Enums\ItemCondition;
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
 * Memajukan tahap perbaikan dan menyesuaikan barang (ADR 0006):
 * - dikerjakan: barang tetap diperbaiki;
 * - selesai: barang tersedia dengan kondisi baik atau rusak ringan;
 * - tidak_bisa_diperbaiki: barang tidak aktif dan rusak berat.
 */
final class UpdateRepairStatus
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Repair $repair, RepairProgressData $data): Repair
    {
        Gate::forUser($operator)->authorize('repair', $repair->item);

        [$locked, $item] = DB::transaction(function () use ($repair, $data): array {
            /** @var Repair $locked */
            $locked = Repair::query()->lockForUpdate()->findOrFail($repair->id);
            /** @var Item $item */
            $item = Item::withTrashed()->lockForUpdate()->findOrFail($locked->item_id);

            if (! $locked->status->canMoveTo($data->status)) {
                throw ValidationException::withMessages(['status' => __('bmn.errors.repair_stage', [
                    'from' => $locked->status->label(),
                    'to' => $data->status->label(),
                ])]);
            }

            // Isian kosong tidak menimpa catatan tahap sebelumnya.
            $details = array_filter([
                'action_taken' => $data->actionTaken,
                'technician_or_vendor' => $data->technicianOrVendor,
                'cost' => $data->cost,
            ], fn (?string $value): bool => $value !== null);

            $locked->update([
                'status' => $data->status,
                'finished_at' => $data->status->isOpen() ? null : now(),
                ...$details,
            ]);

            match ($data->status) {
                RepairStatus::Finished => $item->update(['status' => ItemStatus::Available, 'condition' => $data->conditionAfter]),
                RepairStatus::Unrepairable => $item->update(['status' => ItemStatus::Inactive, 'condition' => ItemCondition::MajorDamage]),
                default => null,
            };

            return [$locked, $item];
        });

        $this->events->record('bmn.repair.updated', 'bmn', EventOutcome::Success, $locked, $operator, [
            'inventory_code' => $item->inventory_code,
            'status' => $locked->status->value,
            'cost' => $locked->cost,
        ]);

        return $locked;
    }
}
