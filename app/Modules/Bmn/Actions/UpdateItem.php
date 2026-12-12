<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Data\ItemDetailsData;
use App\Modules\Bmn\Models\Item;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah data barang (nama, kategori, seksi, kode barang, dan sebagainya).
 * Lokasi, status, dan kondisi tidak diubah di sini.
 */
final class UpdateItem
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Item $item, ItemDetailsData $data): Item
    {
        Gate::forUser($operator)->authorize('update', $item);

        if ($data->assetCode !== null && Item::withTrashed()
            ->where('asset_code', $data->assetCode)
            ->where('nup', $data->nup)
            ->whereKeyNot($item->id)
            ->exists()) {
            throw ValidationException::withMessages(['asset_code' => __('bmn.errors.duplicate_asset')]);
        }

        $item->fill($data->toAttributes());
        $changed = array_keys($item->getDirty());

        if ($changed === []) {
            return $item;
        }

        $item->save();

        $this->events->record('bmn.item.updated', 'bmn', EventOutcome::Success, $item, $operator, [
            'inventory_code' => $item->inventory_code,
            'changed_fields' => $changed,
        ]);

        return $item;
    }
}
