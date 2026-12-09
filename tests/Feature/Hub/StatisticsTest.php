<?php

use App\Modules\Hub\Filament\Resources\AuditLogs\AuditLogResource;
use App\Modules\Hub\Filament\Widgets\ClicksByServiceTable;
use App\Modules\Hub\Filament\Widgets\ClicksByUnitTable;
use App\Modules\Hub\Filament\Widgets\ClickSummaryWidget;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\ClickLog;
use App\Modules\Hub\Models\LoginLog;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Stats\ClickStatistics;
use App\Modules\Hub\Stats\StatisticsFilter;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| AC17: pegawai seksi lain ditolak (unit_denied) dan statistik bisa disaring
| per seksi.
*/

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');
});

function unitId(string $code): int
{
    return (int) Unit::query()->where('code', $code)->value('id');
}

it('menolak pegawai seksi lain dan menghitungnya di statistik seksi tersebut', function () {
    $service = Service::factory()->create(['name' => 'Layanan RHL', 'allowed_units' => [unitId('RHL')]]);
    $app = Application::factory()->for($service)->create(['url' => 'https://rhl.example.test']);
    $rhl = createUserWithRole('pegawai', ['unit_id' => unitId('RHL')]);
    $pe = createUserWithRole('pegawai', ['unit_id' => unitId('PE')]);

    $this->actingAs($rhl)->get('/go/'.$app->slug)->assertRedirect('https://rhl.example.test');
    $this->actingAs($pe)->get('/go/'.$app->slug)->assertRedirect(route('access.denied'));
    $this->get(route('access.denied'))->assertSee('hanya untuk seksi tertentu');

    $stats = app(ClickStatistics::class);

    expect($stats->summary(new StatisticsFilter(unitId('PE'))))->toMatchArray(['total' => 1, 'allowed' => 0, 'denied' => 1])
        ->and($stats->summary(new StatisticsFilter(unitId('RHL'))))->toMatchArray(['total' => 1, 'allowed' => 1, 'denied' => 0])
        ->and($stats->summary(new StatisticsFilter))->toMatchArray(['total' => 2])
        ->and($stats->byService(new StatisticsFilter(unitId('PE'))))->toBe([['label' => 'Layanan RHL', 'total' => 1, 'allowed' => 0, 'denied' => 1]])
        ->and($stats->byResult(new StatisticsFilter)[__('access.result_labels.unit_denied')])->toBe(1);
});

it('mengelompokkan klik per sumber, per seksi, dan klik tamu', function () {
    $app = Application::factory()->for(Service::factory()->public())->create();
    $user = User::factory()->create(['unit_id' => unitId('TU')]);
    $make = fn (?int $userId, string $source, string $result, $at = null) => ClickLog::query()->create([
        'service_id' => $app->service_id, 'application_id' => $app->id, 'user_id' => $userId,
        'source' => $source, 'result' => $result, 'ip_hash' => str_repeat('a', 64), 'clicked_at' => $at ?? now(),
    ]);

    $make($user->id, 'qr', 'allowed');
    $make(null, 'wordpress', 'allowed');
    $make(null, 'web', 'need_login');
    $make(null, 'web', 'allowed', now()->subDays(40));

    $stats = app(ClickStatistics::class);
    $filter = StatisticsFilter::fromArray(['days' => 30]);

    expect($stats->bySource($filter))->toMatchArray([__('stats.sources.qr') => 1, __('stats.sources.wordpress') => 1, __('stats.sources.web') => 1])
        ->and(collect($stats->byUnit($filter))->pluck('total', 'label')->all())
        ->toMatchArray([__('stats.no_unit') => 2, Unit::query()->find(unitId('TU'))->name => 1])
        ->and($stats->summary(StatisticsFilter::fromArray(['days' => 90]))['total'])->toBe(4)
        ->and(StatisticsFilter::fromArray(['days' => 5])->days)->toBe(30);
});

it('menghitung login gagal di ringkasan', function () {
    LoginLog::query()->create(['email_masked' => 'x***@example.com', 'email_hash' => str_repeat('b', 64), 'success' => false, 'reason' => 'not_registered', 'method' => 'google', 'ip_hash' => str_repeat('c', 64), 'created_at' => now()]);

    expect(app(ClickStatistics::class)->summary(new StatisticsFilter)['login_failed'])->toBe(1);
});

it('menampilkan widget statistik dan filter seksi untuk administrator', function () {
    $this->actingAs(createAdministrator());

    $this->get('/admin')->assertOk()->assertSee(__('stats.filters.unit'));

    Livewire::test(ClickSummaryWidget::class, ['pageFilters' => ['unit_id' => unitId('PE'), 'days' => 7]])->assertOk()->assertSee(__('stats.summary.total'));
    Livewire::test(ClicksByServiceTable::class)->assertOk()->assertSee(__('stats.empty'));
    Livewire::test(ClicksByUnitTable::class)->assertOk();
});

it('menyembunyikan statistik dari operator layanan', function () {
    $this->actingAs(createUserWithRole(User::ROLE_SERVICE_OPERATOR));

    $this->get('/admin')->assertOk()->assertDontSee(__('stats.summary.total'));
    expect(ClickSummaryWidget::canView())->toBeFalse();
});

it('menampilkan log audit hanya untuk administrator, termasuk perubahan pengguna', function () {
    $admin = createAdministrator();
    $user = User::factory()->create(['name' => 'Sebelum']);
    $this->actingAs($admin);
    $user->update(['name' => 'Sesudah']);

    $activity = Activity::query()->where('log_name', 'user')->where('event', 'updated')->latest('id')->first();
    expect($activity->properties['attributes'])->toMatchArray(['name' => 'Sesudah'])
        ->and($activity->properties->toArray())->not->toHaveKey('attributes.password');

    $this->get(AuditLogResource::getUrl('index'))->assertOk();
    $this->actingAs(createUserWithRole(User::ROLE_SERVICE_OPERATOR))->get(AuditLogResource::getUrl('index'))->assertForbidden();
});
