<?php

namespace App\Modules\Bmn\database\seeders;

use App\Modules\Bmn\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Kategori awal perangkat elektronik. Bisa diubah Operator BMN di panel (S7);
 * kategori yang sudah ada tidak ditimpa.
 */
class CategorySeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const CATEGORIES = ['Laptop', 'PC', 'Printer', 'Proyektor', 'Kamera', 'GPS', 'Drone', 'Lainnya'];

    public function run(): void
    {
        foreach (self::CATEGORIES as $index => $name) {
            Category::query()->firstOrCreate(['name' => $name], ['sort_order' => ($index + 1) * 10, 'is_active' => true]);
        }
    }
}
