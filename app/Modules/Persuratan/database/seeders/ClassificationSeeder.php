<?php

namespace App\Modules\Persuratan\database\seeders;

use App\Modules\Persuratan\Actions\ImportClassifications;
use Illuminate\Database\Seeder;

/**
 * Kode klasifikasi arsip dari docs/data/klasifikasi-arsip.csv. Isinya diisi
 * staf TU dari Lampiran II Permenhut 4/2026, bukan dikarang di kode.
 */
class ClassificationSeeder extends Seeder
{
    public const CSV_PATH = 'docs/data/klasifikasi-arsip.csv';

    public function run(ImportClassifications $import): void
    {
        $path = base_path(self::CSV_PATH);

        if (! is_file($path)) {
            return;
        }

        $result = $import($path);

        foreach ($result['errors'] as $error) {
            $this->command?->warn($error);
        }
    }
}
