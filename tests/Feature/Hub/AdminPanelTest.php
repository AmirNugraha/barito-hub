<?php

use App\Modules\Hub\Filament\Resources\Units\Pages\CreateUnit;
use App\Modules\Hub\Filament\Resources\Units\Pages\EditUnit;
use App\Modules\Hub\Filament\Resources\Units\Pages\ListUnits;
use App\Modules\Hub\Filament\Resources\Units\UnitResource;
use App\Shared\Enums\UnitType;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');
});

it('mengarahkan tamu ke halaman /masuk', function () {
    $this->get('/admin')->assertRedirect('/masuk');
});

it('tidak lagi menyediakan login sandi bawaan Filament', function () {
    $this->get('/admin/login')->assertNotFound();
});

it('membuka dashboard dan menu Unit kerja untuk administrator', function () {
    $this->actingAs(createAdministrator());

    $this->get('/admin')->assertOk();
    $this->get(UnitResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Unit kerja')
        ->assertSee('Seksi Rehabilitasi Hutan dan Lahan');
});

it('menolak pengguna tanpa peran administrator, operator layanan, atau pimpinan', function (string $role) {
    $this->actingAs(createUserWithRole($role));

    $this->get('/admin')->assertForbidden();
    $this->get(UnitResource::getUrl('index'))->assertForbidden();
})->with(array_values(array_diff(User::ROLES, [User::ROLE_ADMINISTRATOR, User::ROLE_SERVICE_OPERATOR, User::ROLE_LEADER])));

it('membuka panel untuk operator layanan tetapi tidak menu Unit kerja', function () {
    $this->actingAs(createUserWithRole(User::ROLE_SERVICE_OPERATOR));

    $this->get('/admin')->assertOk();
    $this->get(UnitResource::getUrl('index'))->assertForbidden();
});

it('menolak administrator yang nonaktif', function () {
    $admin = createAdministrator(['is_active' => false]);
    $this->actingAs($admin);

    $this->get('/admin')->assertForbidden();
});

it('menampilkan daftar unit kerja berurutan', function () {
    $this->actingAs(createAdministrator());

    Livewire::test(ListUnits::class)
        ->assertCanSeeTableRecords(Unit::query()->orderBy('sort_order')->get(), inOrder: true);
});

it('membuat unit kerja baru lewat panel dan mencatat kejadian', function () {
    $this->actingAs(createAdministrator());

    Livewire::test(CreateUnit::class)
        ->fillForm([
            'code' => 'kf',
            'name' => 'Kelompok Jabatan Fungsional',
            'type' => UnitType::FunctionalGroup->value,
            'sort_order' => 60,
            'is_active' => true,
            'sees_all_units' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $unit = Unit::query()->where('code', 'KF')->sole();

    expect($unit->type)->toBe(UnitType::FunctionalGroup)
        ->and(AppEvent::query()->where('event_type', 'unit.created')->where('subject_id', (string) $unit->id)->exists())->toBeTrue();
});

it('menolak kode unit ganda', function () {
    $this->actingAs(createAdministrator());

    Livewire::test(CreateUnit::class)
        ->fillForm([
            'code' => 'TU',
            'name' => 'Duplikat',
            'type' => UnitType::Section->value,
            'sort_order' => 1,
        ])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique']);
});

it('mengubah unit kerja lewat panel', function () {
    $admin = createAdministrator();
    $this->actingAs($admin);
    $unit = Unit::query()->where('code', 'PE')->sole();

    Livewire::test(EditUnit::class, ['record' => $unit->getRouteKey()])
        ->fillForm(['name' => 'Seksi Perencanaan, Evaluasi, dan Pelaporan', 'head_user_id' => $admin->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($unit->fresh())
        ->name->toBe('Seksi Perencanaan, Evaluasi, dan Pelaporan')
        ->head_user_id->toBe($admin->id);
});
