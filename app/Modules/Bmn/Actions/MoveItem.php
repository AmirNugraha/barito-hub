<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Modules\Bmn\Models\LocationHistory;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Memindahkan barang ke lokasi lain dan mencatatnya di riwayat lokasi (AC10).
 * Boleh saat barang dipinjam: lokasi adalah tempat simpan barang.
 */
final class MoveItem
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Item $item, int $locationId, ?string $notes = null): LocationHistory
    {
        Gate::forUser($operator)->authorize('move', $item);

        $notes = $notes !== null && trim($notes) !== '' ? mb_substr(trim($notes), 0, 255) : null;

        [$history, $locked] = DB::transaction(function () use ($operator, $item, $locationId, $notes): array {
            /** @var Item $locked */
            $locked = Item::query()->lockForUpdate()->findOrFail($item->id);

            if (! Location::query()->whereKey($locationId)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['location_id' => __('bmn.errors.inactive_reference')]);
            }

            if ($locked->location_id === $locationId) {
                throw ValidationException::withMessages(['location_id' => __('bmn.errors.same_location')]);
            }

            $history = LocationHistory::query()->create([
                'item_id' => $locked->id,
                'from_location_id' => $locked->location_id,
                'to_location_id' => $locationId,
                'moved_at' => now(),
                'moved_by' => $operator->id,
                'notes' => $notes,
            ]);
            $locked->update(['location_id' => $locationId]);

            return [$history, $locked];
        });

        $this->events->record('bmn.item.moved', 'bmn', EventOutcome::Success, $locked, $operator, [
            'inventory_code' => $locked->inventory_code,
            'from_location_id' => $history->from_location_id,
            'to_location_id' => $history->to_location_id,
        ]);

        return $history;
    }
}
