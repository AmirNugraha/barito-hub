<?php

namespace Database\Seeders;

use App\Modules\Bmn\database\seeders\BmnSeeder;
use App\Modules\Hub\database\seeders\ServiceSeeder;
use App\Modules\Persuratan\database\seeders\PersuratanSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Semua seeder aman dijalankan ulang (idempoten).
     */
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            RoleSeeder::class,
            AdminUserSeeder::class,
            ServiceSeeder::class,
        ]);

        if (config('modules.persuratan.enabled') === true) {
            $this->call(PersuratanSeeder::class);
        }

        if (config('modules.bmn.enabled') === true) {
            $this->call(BmnSeeder::class);
        }
    }
}
