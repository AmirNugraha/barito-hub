<?php

namespace App\Modules\Bmn\Support;

use App\Modules\Bmn\Models\Item;
use App\Shared\Contracts\UnitReferences;
use App\Shared\Models\Unit;

/**
 * Seksi penanggung jawab barang (termasuk barang terhapus) tidak boleh hilang:
 * unitnya hanya bisa dinonaktifkan.
 */
final class BmnUnitReferences implements UnitReferences
{
    public function isReferenced(Unit $unit): bool
    {
        return Item::withTrashed()->where('unit_id', $unit->id)->exists();
    }
}
