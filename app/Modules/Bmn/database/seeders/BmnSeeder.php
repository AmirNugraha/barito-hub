<?php

namespace App\Modules\Bmn\database\seeders;

use Illuminate\Database\Seeder;

/**
 * Data awal modul BMN. Aman dijalankan ulang. Lokasi dan barang asli tidak
 * dibuat di sini: diisi Operator BMN lewat panel atau impor (S7).
 */
class BmnSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        if (app()->environment('local')) {
            $this->call(BmnLocalSeeder::class);
        }
    }
}
