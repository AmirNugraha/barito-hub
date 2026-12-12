<?php

namespace App\Modules\Persuratan\database\seeders;

use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\NumberFormat;
use Illuminate\Database\Seeder;

/**
 * Jenis naskah awal. Kode final dicek staf TU terhadap tata naskah dinas
 * Kementerian Kehutanan dan bisa diubah lewat panel /persuratan (S5).
 */
class DocumentTypeSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'S' => 'Surat Dinas',
        'ND' => 'Nota Dinas',
        'ST' => 'Surat Tugas',
        'SK' => 'Surat Keputusan',
        'BA' => 'Berita Acara',
        'SE' => 'Surat Edaran',
        'KET' => 'Surat Keterangan',
        'UND' => 'Undangan',
    ];

    public function run(): void
    {
        $formatId = NumberFormat::query()->where('is_default', true)->orderBy('id')->value('id');
        $order = 0;

        foreach (self::TYPES as $code => $name) {
            $order += 10;
            DocumentType::query()->firstOrCreate(['code' => $code], [
                'name' => $name,
                'format_id' => $formatId,
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }
    }
}
