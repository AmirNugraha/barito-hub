<?php

use App\Modules\Hub\Actions\Services\UpdateService;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Filament\Pages\HomeQrCode;
use App\Modules\Hub\Filament\Resources\Announcements\AnnouncementResource;
use App\Modules\Hub\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Modules\Hub\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Modules\Hub\Filament\Resources\Services\Pages\EditService;
use App\Modules\Hub\Filament\Resources\Services\Pages\ListServices;
use App\Modules\Hub\Filament\Resources\Services\RelationManagers\ApplicationsRelationManager;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Resources\Units\UnitResource;
use App\Modules\Hub\Filament\Resources\Users\UserResource;
use App\Modules\Hub\Models\Announcement;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\Unit;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');

    $this->own = Service::factory()->create(['name' => 'Layanan Milik Operator', 'sort_order' => 1]);
    $this->other = Service::factory()->create(['name' => 'Layanan Orang Lain', 'sort_order' => 2]);
    $this->operator = createServiceOperator($this->own);
    $this->actingAs($this->operator);
});

it('hanya menampilkan layanan yang ditugaskan di daftar layanan (AC06)', function () {
    $this->get(ServiceResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Layanan Milik Operator')
        ->assertDontSee('Layanan Orang Lain');

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$this->own])
        ->assertCanNotSeeTableRecords([$this->other]);
});

it('membuka layanan sendiri tetapi menolak layanan lain dengan 403 (AC06)', function () {
    $this->get(ServiceResource::getUrl('edit', ['record' => $this->own]))->assertOk();
    $this->get(ServiceResource::getUrl('edit', ['record' => $this->other]))->assertForbidden();
});

it('menolak halaman aturan akses, Pengguna, Unit kerja, dan tambah layanan (AC06)', function () {
    $this->get(ServiceResource::getUrl('access', ['record' => $this->own]))->assertForbidden();
    $this->get(ServiceResource::getUrl('create'))->assertForbidden();
    $this->get(UserResource::getUrl('index'))->assertForbidden();
    $this->get(UnitResource::getUrl('index'))->assertForbidden();
});

it('mengizinkan operator mengubah isi layanannya tanpa menyentuh aturan akses dan status (AC06)', function () {
    $unit = Unit::query()->where('code', 'TU')->sole();

    Livewire::test(EditService::class, ['record' => $this->own->getRouteKey()])
        ->fillForm([
            'name' => 'Layanan Milik Operator',
            'short_description' => 'Deskripsi baru dari operator',
            'service_hours' => 'Senin-Kamis',
            'owner_unit_id' => $unit->id,
            'is_active' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $this->own->fresh();

    expect($fresh->short_description)->toBe('Deskripsi baru dari operator')
        ->and($fresh->service_hours)->toBe('Senin-Kamis')
        ->and($fresh->is_active)->toBeTrue()
        ->and($fresh->owner_unit_id)->toBeNull()
        ->and($fresh->requires_login)->toBeTrue();
});

it('menolak Action ubah layanan milik operator lain (AC06)', function () {
    app(UpdateService::class)($this->operator, $this->other, ServiceData::fromArray(['name' => 'Dibajak']));
})->throws(AuthorizationException::class);

it('mengelola aplikasi layanan sendiri tanpa aturan akses (AC06)', function () {
    Livewire::test(ApplicationsRelationManager::class, [
        'ownerRecord' => $this->own,
        'pageClass' => EditService::class,
    ])
        ->callAction(TestAction::make('create')->table(), [
            'name' => 'Aplikasi Operator',
            'url' => 'https://aplikasi-operator.example.test',
            'inherit_access' => false,
            'requires_login' => false,
        ])
        ->assertHasNoFormErrors();

    $app = Application::query()->where('name', 'Aplikasi Operator')->sole();

    expect($app->service_id)->toBe($this->own->id)
        ->and($app->inherit_access)->toBeTrue()
        ->and($app->requires_login)->toBeTrue();

    expect(ApplicationsRelationManager::canViewForRecord($this->other, EditService::class))->toBeFalse();
});

it('membatasi pengumuman operator ke layanannya sendiri (AC06)', function () {
    $mine = Announcement::factory()->for($this->own)->create(['title' => 'Pengumuman saya']);
    $theirs = Announcement::factory()->for($this->other)->create(['title' => 'Pengumuman lain']);
    $general = Announcement::factory()->create(['title' => 'Pengumuman umum']);

    Livewire::test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs, $general]);

    $this->get(AnnouncementResource::getUrl('edit', ['record' => $theirs]))->assertForbidden();
    $this->get(AnnouncementResource::getUrl('edit', ['record' => $general]))->assertForbidden();

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Tanpa layanan', 'service_id' => null, 'level' => 'info'])
        ->call('create')
        ->assertHasFormErrors(['service_id' => 'required']);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(['title' => 'Ke layanan lain', 'service_id' => $this->other->id, 'level' => 'info'])
        ->call('create')
        ->assertHasFormErrors(['service_id']);

    expect(Announcement::query()->whereIn('title', ['Tanpa layanan', 'Ke layanan lain'])->exists())->toBeFalse();
});

it('membuka halaman QR beranda untuk operator', function () {
    $this->get(HomeQrCode::getUrl())->assertOk();
});
