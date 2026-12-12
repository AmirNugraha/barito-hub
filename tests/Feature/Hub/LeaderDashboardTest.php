<?php

use App\Modules\Hub\Filament\Pages\Dashboard;
use App\Modules\Hub\Filament\Pages\HomeQrCode;
use App\Modules\Hub\Filament\Pages\LeaderDashboard;
use App\Modules\Hub\Filament\Pages\MonthlyReports;
use App\Modules\Hub\Filament\Pages\Settings;
use App\Modules\Hub\Filament\Resources\Announcements\AnnouncementResource;
use App\Modules\Hub\Filament\Resources\AuditLogs\AuditLogResource;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Resources\Units\UnitResource;
use App\Modules\Hub\Filament\Resources\Users\UserResource;
use App\Modules\Hub\Filament\Widgets\Leader\UnitReportTable;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| AC18: kepala seksi hanya melihat data seksinya, pimpinan balai melihat semua
| seksi, dan dashboard hanya-baca. Pimpinan masuk /admin (dengan TOTP) tetapi
| hanya melihat Dashboard pimpinan dan Laporan bulanan.
*/

beforeEach(function () {
    seedLeaderReportData();
    Filament::setCurrentPanel('admin');
});

function reportTable(string $source, array $filters = []): Testable
{
    return Livewire::test(UnitReportTable::class, ['source' => $source, 'pageFilters' => array_merge(['period' => '2026-11'], $filters)]);
}

it('mengarahkan pimpinan dari beranda /admin ke Dashboard pimpinan', function () {
    $this->actingAs(createLeader('RHL'));

    $this->get('/admin')->assertRedirect(LeaderDashboard::getUrl());
    $this->get(LeaderDashboard::getUrl())
        ->assertOk()
        ->assertSee(__('reports.dashboard.title'))
        ->assertSee(__('reports.dashboard.scope_unit', ['unit' => 'Seksi Rehabilitasi Hutan dan Lahan']))
        ->assertSee('wire:poll.60s', false);
    $this->get(MonthlyReports::getUrl())->assertOk();
});

it('mewajibkan TOTP sebelum pimpinan memakai panel', function () {
    $leader = User::factory()->withRole(User::ROLE_LEADER)->create();

    $this->actingAs($leader)->get(LeaderDashboard::getUrl())->assertRedirect('/admin/multi-factor-authentication/set-up');
});

it('menutup menu lain di /admin bagi pimpinan', function (string $url) {
    $this->actingAs(createLeader('PIMP'));

    $this->get($url)->assertForbidden();
})->with([
    'layanan' => fn () => ServiceResource::getUrl('index'),
    'pengumuman' => fn () => AnnouncementResource::getUrl('index'),
    'pegawai' => fn () => UserResource::getUrl('index'),
    'unit kerja' => fn () => UnitResource::getUrl('index'),
    'log audit' => fn () => AuditLogResource::getUrl('index'),
    'pengaturan' => fn () => Settings::getUrl(),
    'QR beranda' => fn () => HomeQrCode::getUrl(),
]);

it('tidak memberi pimpinan hak ubah apa pun', function () {
    $leader = createLeader('PIMP');
    $service = Service::query()->firstOrFail();

    expect(Gate::forUser($leader)->allows('create', Service::class))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('update', $service))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('viewAny', User::class))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('manageSettings'))->toBeFalse()
        ->and(Gate::forUser($leader)->allows('viewStatistics'))->toBeFalse()
        ->and(Dashboard::shouldRegisterNavigation())->toBeTrue();

    $this->actingAs($leader);

    expect(Dashboard::shouldRegisterNavigation())->toBeFalse();
});

it('hanya menampilkan data seksi sendiri untuk kepala seksi, walau filter dipaksa', function () {
    $this->actingAs(createLeader('TU'));
    $rhl = (int) Unit::query()->where('code', 'RHL')->value('id');

    foreach (['layanan', 'surat', 'bmn'] as $source) {
        reportTable($source)->assertSee('Subbagian Tata Usaha')->assertDontSee('Seksi Rehabilitasi Hutan dan Lahan');
        reportTable($source, ['unit_id' => $rhl])->assertSee('Subbagian Tata Usaha')->assertDontSee('Seksi Rehabilitasi Hutan dan Lahan');
    }

    reportTable('layanan')->assertDontSee(__('reports.no_unit'));
});

it('menampilkan semua seksi untuk pimpinan balai dan bisa disaring per seksi', function () {
    $this->actingAs(createLeader('PIMP'));
    $rhl = (int) Unit::query()->where('code', 'RHL')->value('id');

    reportTable('surat')->assertSee('Subbagian Tata Usaha')->assertSee('Seksi Rehabilitasi Hutan dan Lahan');
    reportTable('bmn')->assertSee('450.000');
    reportTable('surat', ['unit_id' => $rhl])->assertDontSee('Subbagian Tata Usaha')->assertSee('Nota Dinas');
});

it('menampilkan pesan bila pimpinan belum terhubung ke unit', function () {
    $this->actingAs(createUserWithRole(User::ROLE_LEADER));

    $this->get(LeaderDashboard::getUrl())->assertOk()->assertSee(__('reports.dashboard.scope_none'));
    reportTable('surat')->assertSee(__('reports.dashboard.empty'));
});

it('hanya-baca: dashboard pimpinan tidak punya aksi', function () {
    $this->actingAs(createLeader('PIMP'));

    $page = Livewire::test(LeaderDashboard::class);

    expect($page->instance()->getCachedHeaderActions())->toBe([]);
    $page->assertDontSeeHtml('mountAction(');
});

it('menolak dashboard pimpinan untuk operator layanan dan pegawai', function () {
    $this->actingAs(createUserWithRole(User::ROLE_SERVICE_OPERATOR));
    $this->get(LeaderDashboard::getUrl())->assertForbidden();

    $this->actingAs(createUserWithRole('pegawai'));
    $this->get(LeaderDashboard::getUrl())->assertForbidden();
});
