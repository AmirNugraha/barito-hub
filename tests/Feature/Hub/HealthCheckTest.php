<?php

use App\Modules\Hub\Actions\Applications\SetApplicationHealthCheck;
use App\Modules\Hub\Actions\Health\CheckApplicationHealth;
use App\Modules\Hub\Catalog\ApplicationHealth;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Filament\Resources\Services\Pages\EditService;
use App\Modules\Hub\Filament\Resources\Services\RelationManagers\ApplicationsRelationManager;
use App\Modules\Hub\Infrastructure\HttpHealthChecker;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\HealthCheck;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\HealthChecker;
use App\Shared\Data\HealthCheckResult;
use App\Shared\Models\AppEvent;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F12: cek status aplikasi yang ditandai, tiap 5 menit lewat scheduler.
| Katalog hanya menampilkan titik status; URL tidak pernah tercetak.
*/

/**
 * Pemeriksa palsu: hasil per URL, dan mencatat URL yang diperiksa.
 */
final class FakeHealthChecker implements HealthChecker
{
    /** @var list<string> */
    public array $checked = [];

    /** @param array<string, bool> $up */
    public function __construct(public array $up = []) {}

    public function check(string $url): HealthCheckResult
    {
        $this->checked[] = $url;
        $isUp = $this->up[$url] ?? true;

        return new HealthCheckResult($isUp ? 200 : 503, 42, $isUp);
    }
}

function fakeHealthChecker(array $up = []): FakeHealthChecker
{
    $fake = new FakeHealthChecker($up);
    app()->instance(HealthChecker::class, $fake);

    return $fake;
}

function monitoredApplication(array $attributes = [], ?Service $service = null): Application
{
    return Application::factory()
        ->for($service ?? Service::factory()->create())
        ->create(array_merge(['health_check_enabled' => true], $attributes));
}

beforeEach(function () {
    seedReferenceData();
});

describe('HttpHealthChecker', function () {
    it('menilai kode di bawah 500 sebagai aktif', function (int $status, bool $up) {
        Http::fake(['*' => Http::response('', $status, $status === 302 ? ['Location' => 'https://lain.example.test/login'] : [])]);

        $result = (new HttpHealthChecker)->check('https://aplikasi.example.test/masuk');

        expect($result->statusCode)->toBe($status)
            ->and($result->isUp)->toBe($up)
            ->and($result->responseMs)->toBeGreaterThanOrEqual(0);
    })->with([
        'ok' => [200, true],
        'pengalihan ke login' => [302, true],
        'perlu login' => [401, true],
        'galat server' => [500, false],
        'tidak tersedia' => [503, false],
    ]);

    it('tidak mengikuti pengalihan dan memakai user agent aplikasi', function () {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://lain.example.test/login'])]);

        (new HttpHealthChecker)->check('https://aplikasi.example.test/masuk');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://aplikasi.example.test/masuk'
            && $request->method() === 'GET'
            && $request->header('User-Agent') === [config('app.name').' status check']);
    });

    it('menilai galat koneksi sebagai tidak aktif', function () {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $result = (new HttpHealthChecker)->check('https://mati.example.test');

        expect($result->statusCode)->toBeNull()
            ->and($result->isUp)->toBeFalse();
    });

    it('terikat sebagai implementasi HealthChecker', function () {
        expect(app(HealthChecker::class))->toBeInstanceOf(HttpHealthChecker::class);
    });
});

describe('CheckApplicationHealth', function () {
    it('hanya memeriksa aplikasi aktif yang ditandai dan bukan khusus kantor', function () {
        $checked = monitoredApplication(['url' => 'https://dicek.example.test']);
        monitoredApplication(['url' => 'https://tidak-ditandai.example.test', 'health_check_enabled' => false]);
        monitoredApplication(['url' => 'https://nonaktif.example.test', 'is_active' => false]);
        monitoredApplication(['url' => 'http://10.0.0.5/kantor'], Service::factory()->officeOnly()->create());
        monitoredApplication(['url' => 'https://layanan-nonaktif.example.test'], Service::factory()->inactive()->create());
        monitoredApplication(['url' => 'https://aplikasi-kantor.example.test', 'inherit_access' => false, 'requires_login' => true, 'network_scope' => NetworkScope::OfficeOnly]);
        $fake = fakeHealthChecker();

        $result = app(CheckApplicationHealth::class)();

        expect($fake->checked)->toBe(['https://dicek.example.test'])
            ->and($result)->toBe(['checked' => 1, 'down' => 0, 'changed' => 0, 'pruned' => 0])
            ->and(HealthCheck::query()->sole())
            ->application_id->toBe($checked->id)
            ->status_code->toBe(200)
            ->response_ms->toBe(42)
            ->is_up->toBeTrue();
    });

    it('mencatat kejadian hanya saat status berubah', function () {
        $application = monitoredApplication(['url' => 'https://naik-turun.example.test']);
        $fake = fakeHealthChecker(['https://naik-turun.example.test' => true]);
        $check = fn () => app(CheckApplicationHealth::class)();

        $check();
        $this->travel(5)->minutes();
        $check();
        $fake->up['https://naik-turun.example.test'] = false;
        $this->travel(5)->minutes();
        $down = $check();
        $this->travel(5)->minutes();
        $check();
        $fake->up['https://naik-turun.example.test'] = true;
        $this->travel(5)->minutes();
        $check();

        $events = AppEvent::query()->where('event_type', 'application.health_changed')->orderBy('id')->get();

        expect(HealthCheck::query()->where('application_id', $application->id)->count())->toBe(5)
            ->and($down)->toMatchArray(['down' => 1, 'changed' => 1])
            ->and($events)->toHaveCount(2)
            ->and($events[0]->outcome->value)->toBe('failed')
            ->and($events[0]->metadata)->toEqual(['is_up' => false, 'status_code' => 503])
            ->and($events[1]->outcome->value)->toBe('success')
            ->and(json_encode($events->pluck('metadata')))->not->toContain('naik-turun.example.test');
    });

    it('menghapus hasil cek yang lebih tua dari 30 hari', function () {
        $application = monitoredApplication();
        fakeHealthChecker();
        $row = fn (int $days) => HealthCheck::query()->create([
            'application_id' => $application->id, 'status_code' => 200, 'response_ms' => 10, 'is_up' => true,
            'checked_at' => now()->subDays($days),
        ]);
        $row(31);
        $kept = $row(29);

        $result = app(CheckApplicationHealth::class)();

        expect($result['pruned'])->toBe(1)
            ->and(HealthCheck::query()->whereKey($kept->id)->exists())->toBeTrue()
            ->and(HealthCheck::query()->count())->toBe(2);
    });

    it('dijalankan lewat perintah dan dijadwalkan tiap 5 menit', function () {
        monitoredApplication();
        fakeHealthChecker();

        $this->artisan('hub:check-applications')->assertSuccessful();

        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'hub:check-applications'));

        expect(HealthCheck::query()->count())->toBe(1)
            ->and($event)->not->toBeNull()
            ->and($event->expression)->toBe('*/5 * * * *')
            ->and($event->withoutOverlapping)->toBeTrue();
    });
});

describe('Penanda cek status', function () {
    it('menolak menandai aplikasi khusus jaringan kantor', function () {
        $application = monitoredApplication(['health_check_enabled' => false], Service::factory()->officeOnly()->create());

        app(SetApplicationHealthCheck::class)(createAdministrator(), $application, true);
    })->throws(ValidationException::class);

    it('menyalakan dan mematikan cek status dari tabel aplikasi', function () {
        $service = Service::factory()->create();
        $application = monitoredApplication(['health_check_enabled' => false], $service);
        Filament::setCurrentPanel('admin');
        $this->actingAs(createAdministrator());

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $service, 'pageClass' => EditService::class])
            ->assertTableColumnVisible('health_check_enabled')
            ->call('updateTableColumnState', 'health_check_enabled', (string) $application->id, true);

        expect($application->fresh()->health_check_enabled)->toBeTrue()
            ->and(AppEvent::query()->where('event_type', 'application.health_check_toggled')->sole()->metadata)->toEqual(['enabled' => true]);
    });

    it('tidak mengubah penanda aplikasi khusus kantor dari tabel aplikasi', function () {
        $service = Service::factory()->officeOnly()->create();
        $application = monitoredApplication(['health_check_enabled' => false], $service);
        Filament::setCurrentPanel('admin');
        $this->actingAs(createAdministrator());

        Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $service, 'pageClass' => EditService::class])
            ->call('updateTableColumnState', 'health_check_enabled', (string) $application->id, true);

        expect($application->fresh()->health_check_enabled)->toBeFalse();
    });

    it('hanya administrator yang mengubah penanda', function () {
        $service = Service::factory()->create();
        $application = monitoredApplication(['health_check_enabled' => false], $service);

        app(SetApplicationHealthCheck::class)(createServiceOperator($service), $application, true);
    })->throws(AuthorizationException::class);
});

describe('Titik status di katalog', function () {
    function recordCheck(Application $application, bool $up, int $minutesAgo = 1): void
    {
        HealthCheck::query()->create([
            'application_id' => $application->id, 'status_code' => $up ? 200 : 503, 'response_ms' => 10,
            'is_up' => $up, 'checked_at' => now()->subMinutes($minutesAgo),
        ]);
        app(ApplicationHealth::class)->flush();
    }

    it('menampilkan titik status tanpa mencetak URL', function () {
        $service = Service::factory()->create(['slug' => 'kepegawaian']);
        $up = monitoredApplication(['slug' => 'simpeg', 'url' => 'https://rahasia-simpeg.example.test/masuk'], $service);
        $down = monitoredApplication(['slug' => 'sikep', 'url' => 'https://rahasia-sikep.example.test'], $service);
        recordCheck($up, true);
        recordCheck($down, false);

        $home = $this->get('/')->assertOk()->assertSee('data-health="down"', false)->getContent();
        $page = $this->get('/layanan/kepegawaian')->assertOk()
            ->assertSee('data-health="up"', false)
            ->assertSee('data-health="down"', false)
            ->assertSee(__('catalog.health.down'))
            ->getContent();

        expect($home.$page)->not->toContain('rahasia-simpeg')->not->toContain('rahasia-sikep');
    });

    it('menandai layanan aktif bila semua aplikasinya aktif', function () {
        $service = Service::factory()->create(['slug' => 'keuangan']);
        recordCheck(monitoredApplication([], $service), true);

        $this->get('/')->assertOk()->assertSee('data-health="up"', false)->assertDontSee('data-health="down"', false);
    });

    it('menyembunyikan hasil cek yang basi atau aplikasinya tidak lagi ditandai', function () {
        $stale = monitoredApplication([], Service::factory()->create());
        recordCheck($stale, true, minutesAgo: 20);
        $disabled = monitoredApplication([], Service::factory()->create());
        recordCheck($disabled, false);
        $disabled->update(['health_check_enabled' => false]);
        app(ApplicationHealth::class)->flush();

        $this->get('/')->assertOk()->assertDontSee('data-health=', false);
    });
});
