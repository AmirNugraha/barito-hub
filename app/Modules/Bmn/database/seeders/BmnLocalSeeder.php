<?php

namespace App\Modules\Bmn\database\seeders;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Modules\Bmn\Models\LocationHistory;
use App\Shared\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Data uji untuk mencoba modul di Laragon selama data barang asli belum
 * diimpor (S7). Hanya environment local; nama jelas berlabel UJI.
 */
class BmnLocalSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::query()->where('code', 'TU')->first();
        $category = Category::query()->where('name', 'Laptop')->first();

        if ($unit === null || $category === null) {
            return;
        }

        $location = Location::query()->firstOrCreate(['building' => 'UJI - Gedung contoh', 'room' => 'UJI - Ruang contoh'], ['is_active' => true]);

        foreach (['UJI - Laptop contoh 1', 'UJI - Laptop contoh 2'] as $name) {
            $item = Item::query()->firstOrCreate(['name' => $name], [
                'category_id' => $category->id,
                'location_id' => $location->id,
                'unit_id' => $unit->id,
                'condition' => ItemCondition::Good,
                'status' => ItemStatus::Available,
            ]);

            if ($item->inventory_code === null) {
                $item->update(['inventory_code' => Item::codeFor($item->id)]);
                LocationHistory::query()->create(['item_id' => $item->id, 'to_location_id' => $location->id, 'moved_at' => now()]);
            }
        }
    }
}
