<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\ItemData;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\LocationHistory;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mendaftarkan barang: kode inventaris BMN-00042 dari id (dipakai label QR)
 * dan penempatan pertama di riwayat lokasi. Dipakai panel dan impor (S7).
 */
final class RegisterItem
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, ItemData $data): Item
    {
        Gate::forUser($operator)->authorize('create', Item::class);

        if ($data->assetCode !== null && Item::withTrashed()->where('asset_code', $data->assetCode)->where('nup', $data->nup)->exists()) {
            throw ValidationException::withMessages(['asset_code' => __('bmn.errors.duplicate_asset')]);
        }

        $item = DB::transaction(function () use ($operator, $data): Item {
            $item = Item::query()->create([
                'category_id' => $data->categoryId,
                'location_id' => $data->locationId,
                'unit_id' => $data->unitId,
                'name' => $data->name,
                'condition' => $data->condition,
                'status' => ItemStatus::Available,
                'asset_code' => $data->assetCode,
                'nup' => $data->nup,
                'brand' => $data->brand,
                'model' => $data->model,
                'serial_number' => $data->serialNumber,
                'acquisition_year' => $data->acquisitionYear,
                'notes' => $data->notes,
            ]);
            $item->update(['inventory_code' => Item::codeFor($item->id)]);

            LocationHistory::query()->create([
                'item_id' => $item->id,
                'from_location_id' => null,
                'to_location_id' => $data->locationId,
                'moved_at' => now(),
                'moved_by' => $operator->id,
            ]);

            return $item;
        });

        $this->events->record('bmn.item.created', 'bmn', EventOutcome::Success, $item, $operator, [
            'inventory_code' => $item->inventory_code,
            'unit_id' => $item->unit_id,
            'location_id' => $item->location_id,
        ]);

        return $item;
    }
}
