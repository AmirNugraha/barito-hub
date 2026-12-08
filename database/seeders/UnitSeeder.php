<?php

namespace Database\Seeders;

use App\Shared\Enums\UnitType;
use App\Shared\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Data awal unit kerja BPDAS Barito. Aman dijalankan ulang: unit dicari
 * berdasarkan kode. Setelah itu perubahan dilakukan administrator lewat panel.
 */
class UnitSeeder extends Seeder
{
    /**
     * @var list<array{code: string, name: string, type: UnitType, sees_all_units: bool}>
     */
    public const UNITS = [
        ['code' => 'PIMP', 'name' => 'Pimpinan Balai', 'type' => UnitType::Leadership, 'sees_all_units' => true],
        ['code' => 'TU', 'name' => 'Subbagian Tata Usaha', 'type' => UnitType::Subdivision, 'sees_all_units' => false],
        ['code' => 'PK', 'name' => 'Seksi Penguatan Kelembagaan', 'type' => UnitType::Section, 'sees_all_units' => false],
        ['code' => 'PE', 'name' => 'Seksi Perencanaan dan Evaluasi', 'type' => UnitType::Section, 'sees_all_units' => false],
        ['code' => 'RHL', 'name' => 'Seksi Rehabilitasi Hutan dan Lahan', 'type' => UnitType::Section, 'sees_all_units' => false],
    ];

    public function run(): void
    {
        foreach (self::UNITS as $index => $unit) {
            Unit::query()->firstOrCreate(
                ['code' => $unit['code']],
                [
                    'name' => $unit['name'],
                    'type' => $unit['type'],
                    'sees_all_units' => $unit['sees_all_units'],
                    'is_active' => true,
                    'sort_order' => ($index + 1) * 10,
                ],
            );
        }
    }
}
