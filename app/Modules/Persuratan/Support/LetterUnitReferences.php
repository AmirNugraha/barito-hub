<?php

namespace App\Modules\Persuratan\Support;

use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Contracts\UnitReferences;
use App\Shared\Models\Unit;

/**
 * Seksi pengusul di register nomor surat tidak boleh hilang: unit yang pernah
 * mengusulkan nomor hanya bisa dinonaktifkan.
 */
final class LetterUnitReferences implements UnitReferences
{
    public function isReferenced(Unit $unit): bool
    {
        return OutgoingLetter::query()->where('unit_id', $unit->id)->exists();
    }
}
