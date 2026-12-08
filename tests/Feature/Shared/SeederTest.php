<?php

use App\Shared\Enums\UnitType;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role;

it('mengisi lima unit kerja sesuai dokumen rancangan', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Unit::query()->orderBy('sort_order')->pluck('code')->all())
        ->toBe(['PIMP', 'TU', 'PK', 'PE', 'RHL']);

    $pimpinan = Unit::query()->where('code', 'PIMP')->sole();
    expect($pimpinan->type)->toBe(UnitType::Leadership)
        ->and($pimpinan->sees_all_units)->toBeTrue()
        ->and($pimpinan->name)->toBe('Pimpinan Balai');

    expect(Unit::query()->where('sees_all_units', true)->count())->toBe(1);
    expect(Unit::query()->where('code', 'TU')->value('type'))->toBe(UnitType::Subdivision);
});

it('mengisi enam role', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Role::query()->pluck('name')->sort()->values()->all())->toBe([
        'administrator',
        'operator_bmn',
        'operator_layanan',
        'operator_persuratan',
        'pegawai',
        'pimpinan',
    ]);
});

it('aman dijalankan ulang tanpa duplikat', function () {
    config()->set('hub.initial_admin.email', 'admin@example.test');
    config()->set('hub.initial_admin.password', 'rahasia-lokal-123');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Unit::query()->count())->toBe(5)
        ->and(Role::query()->count())->toBe(6)
        ->and(User::query()->count())->toBe(1);
});

it('tidak menimpa perubahan unit yang dibuat administrator', function () {
    $this->seed(DatabaseSeeder::class);
    Unit::query()->where('code', 'PK')->update(['name' => 'Nama baru dari panel']);

    $this->seed(DatabaseSeeder::class);

    expect(Unit::query()->where('code', 'PK')->value('name'))->toBe('Nama baru dari panel');
});

it('membuat administrator lokal dari konfigurasi', function () {
    config()->set('hub.initial_admin.email', 'admin@example.test');
    config()->set('hub.initial_admin.password', 'rahasia-lokal-123');

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@example.test')->sole();

    expect($admin->hasRole('administrator'))->toBeTrue()
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->unit?->code)->toBe('TU')
        ->and(Hash::check('rahasia-lokal-123', (string) $admin->getAuthPassword()))->toBeTrue();
});

it('melewati administrator lokal bila email kosong', function () {
    config()->set('hub.initial_admin.email', null);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->count())->toBe(0);
});

it('melewati administrator lokal di production', function () {
    config()->set('hub.initial_admin.email', 'admin@example.test');
    app()->detectEnvironment(fn () => 'production');

    app(AdminUserSeeder::class)->run();

    expect(User::query()->count())->toBe(0);
});
