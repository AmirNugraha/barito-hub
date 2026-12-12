<?php

namespace App\Modules\Persuratan\database\seeders;

use App\Modules\Persuratan\Models\Classification;
use Illuminate\Database\Seeder;

/**
 * Data uji untuk mencoba penomoran di Laragon selama CSV klasifikasi belum
 * diisi. Hanya dijalankan di environment local; kodenya jelas berlabel UJI.
 */
class PersuratanLocalSeeder extends Seeder
{
    public function run(): void
    {
        $parent = Classification::query()->firstOrCreate(['code' => 'UJI'], [
            'name' => 'UJI - klasifikasi contoh, bukan kode resmi',
            'level' => 1,
            'is_active' => true,
        ]);

        Classification::query()->firstOrCreate(['code' => 'UJI.01'], [
            'name' => 'UJI - sub klasifikasi contoh, bukan kode resmi',
            'parent_id' => $parent->id,
            'level' => 2,
            'is_active' => true,
        ]);
    }
}
