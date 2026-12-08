<?php

use App\Modules\Hub\Models\Service;
use App\Shared\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Konfigurasi Pest
|--------------------------------------------------------------------------
|
| Tes Feature memakai aplikasi Laravel dan database SQLite in-memory yang
| dimigrasi ulang untuk setiap tes. Tes Unit dan Arch berjalan tanpa database.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Fungsi bantu
|--------------------------------------------------------------------------
*/

function seedReferenceData(): void
{
    test()->seed([UnitSeeder::class, RoleSeeder::class]);
}

function createAdministrator(array $attributes = []): User
{
    test()->seed(RoleSeeder::class);

    return User::factory()->administrator()->create($attributes);
}

function createUserWithRole(string $role, array $attributes = []): User
{
    test()->seed(RoleSeeder::class);

    return User::factory()->withRole($role)->create($attributes);
}

function createServiceOperator(Service ...$services): User
{
    $operator = createUserWithRole(User::ROLE_SERVICE_OPERATOR);

    foreach ($services as $service) {
        $service->operators()->attach($operator);
    }

    return $operator;
}
