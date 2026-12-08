<?php

namespace Database\Seeders;

use App\Modules\Hub\database\seeders\ServiceSeeder;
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
    }
}
