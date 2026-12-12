<?php

namespace App\Modules\Persuratan\database\seeders;

use Illuminate\Database\Seeder;

/**
 * Data awal modul Persuratan. Aman dijalankan ulang.
 */
class PersuratanSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([NumberFormatSeeder::class, DocumentTypeSeeder::class, ClassificationSeeder::class]);

        if (app()->environment('local')) {
            $this->call(PersuratanLocalSeeder::class);
        }
    }
}
