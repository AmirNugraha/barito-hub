<?php

namespace App\Shared\Contracts;

use App\Shared\Models\Unit;

/**
 * Modul yang menyimpan rujukan permanen ke unit kerja (misalnya register nomor
 * surat) mendaftarkan implementasi dengan tag "units.references". Unit yang
 * masih dirujuk tidak boleh dihapus; cukup dinonaktifkan.
 */
interface UnitReferences
{
    public function isReferenced(Unit $unit): bool;
}
