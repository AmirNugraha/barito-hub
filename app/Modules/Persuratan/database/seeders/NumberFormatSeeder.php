<?php

namespace App\Modules\Persuratan\database\seeders;

use App\Modules\Persuratan\Models\NumberFormat;
use Illuminate\Database\Seeder;

/**
 * Format nomor bawaan. {jenis} wajib karena urutan terpisah per jenis naskah
 * (ADR 0005). Pola yang sudah diubah operator tidak ditimpa.
 */
class NumberFormatSeeder extends Seeder
{
    public const DEFAULT_NAME = 'Bawaan';

    public const DEFAULT_PATTERN = '{jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}';

    public function run(): void
    {
        NumberFormat::query()->firstOrCreate(['name' => self::DEFAULT_NAME], [
            'pattern' => self::DEFAULT_PATTERN,
            'reset_period' => NumberFormat::RESET_YEARLY,
            'is_default' => true,
            'is_active' => true,
        ]);
    }
}
