<?php

use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Enums\ClickSource;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\ClickLog;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;

/*
| AC03: /go memeriksa akses, mencatat click_logs dan app_events, lalu 302 ke
| aplikasi atau /akses-ditolak dengan alasan yang jelas.
| AC04: aturan aplikasi menimpa aturan layanan bila inherit_access mati.
*/

beforeEach(function () {
    seedReferenceData();
});

function officeNetworks(array $cidrs): void
{
    $settings = app(OfficeNetworkSettings::class);
    $settings->manual_networks = array_map(fn (string $cidr): array => ['cidr' => $cidr, 'label' => null], $cidrs);
    $settings->save();
}

function pegawai(array $attributes = []): User
{
    return createUserWithRole('pegawai', $attributes);
}

it('meneruskan aplikasi publik dengan 302 dan mencatat klik beserta sumbernya', function () {
    $service = Service::factory()->public()->create();
    $app = Application::factory()->for($service)->create(['url' => 'https://publik.example.test/']);

    $this->get('/?src=wordpress');
    $this->get('/go/'.$app->slug)->assertRedirect('https://publik.example.test/');

    $click = ClickLog::query()->sole();
    expect($click->result)->toBe(AccessResult::Allowed)
        ->and($click->source)->toBe(ClickSource::WordPress)
        ->and($click->application_id)->toBe($app->id)
        ->and($click->service_id)->toBe($service->id)
        ->and($click->user_id)->toBeNull()
        ->and($click->ip_hash)->toHaveLength(64)->not->toContain('127.0.0.1');

    $event = AppEvent::query()->where('event_type', 'access.allowed')->sole();
    expect($event->outcome)->toBe(EventOutcome::Success)
        ->and($event->metadata)->toMatchArray(['source' => 'wordpress', 'result' => 'allowed', 'service' => $service->slug]);
});

it('mengubah jalur hub menjadi URL lengkap', function () {
    $app = Application::factory()->for(Service::factory()->public())->create(['url' => '/persuratan']);

    $this->get('/go/'.$app->slug)->assertRedirect(url('/persuratan'));
});

it('mengarahkan tamu ke /masuk dan kembali ke /go setelah login', function () {
    $app = Application::factory()->for(Service::factory())->create(['url' => 'https://login.example.test/x']);

    $response = $this->get('/go/'.$app->slug)->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(url('/go/'.$app->slug))
        ->and($response->getContent())->not->toContain('login.example.test')
        ->and(ClickLog::query()->sole()->result)->toBe(AccessResult::NeedLogin)
        ->and(AppEvent::query()->where('event_type', 'access.denied')->sole()->metadata['result'])->toBe('need_login');
});

it('meneruskan pegawai yang login ke aplikasi wajib login', function () {
    $user = pegawai();
    $app = Application::factory()->for(Service::factory())->create(['url' => 'https://login.example.test/x']);

    $this->actingAs($user)->get('/go/'.$app->slug)->assertRedirect('https://login.example.test/x');

    expect(ClickLog::query()->sole())
        ->result->toBe(AccessResult::Allowed)
        ->user_id->toBe($user->id);
});

it('menolak dengan alasan yang jelas dan tanpa membocorkan URL', function (Closure $setup, AccessResult $expected, string $message) {
    [$app, $user, $ip] = $setup();

    if ($user !== null) {
        $this->actingAs($user);
    }

    $this->withServerVariables(['REMOTE_ADDR' => $ip])
        ->get('/go/'.$app->slug)
        ->assertRedirect(route('access.denied'));

    $page = $this->get(route('access.denied'))->assertForbidden()->assertSee($message);

    expect($page->getContent())->not->toContain((string) $app->url)
        ->and(ClickLog::query()->sole()->result)->toBe($expected)
        ->and(AppEvent::query()->where('event_type', 'access.denied')->sole())
        ->outcome->toBe(EventOutcome::Denied)
        ->metadata->toMatchArray(['result' => $expected->value]);
})->with([
    'pengguna nonaktif' => [
        fn () => [Application::factory()->for(Service::factory())->create(['url' => 'https://a.example.test']), pegawai(['is_active' => false]), '127.0.0.1'],
        AccessResult::NotRegistered,
        'Akun Anda tidak aktif atau belum terdaftar',
    ],
    'peran tidak cocok' => [
        fn () => [Application::factory()->for(Service::factory()->state(['allowed_roles' => ['pimpinan']]))->create(['url' => 'https://b.example.test']), pegawai(), '127.0.0.1'],
        AccessResult::RoleDenied,
        'hanya untuk peran tertentu',
    ],
    'seksi lain (AC17)' => [
        fn () => [
            Application::factory()->for(Service::factory()->state(['allowed_units' => [Unit::query()->where('code', 'RHL')->value('id')]]))->create(['url' => 'https://c.example.test']),
            pegawai(['unit_id' => Unit::query()->where('code', 'PE')->value('id')]),
            '127.0.0.1',
        ],
        AccessResult::UnitDenied,
        'hanya untuk seksi tertentu',
    ],
    'di luar kantor' => [
        function () {
            officeNetworks(['203.0.113.0/28']);

            return [Application::factory()->for(Service::factory()->public()->officeOnly())->create(['url' => 'http://10.1.2.3/']), null, '198.51.100.7'];
        },
        AccessResult::OutsideOffice,
        'hanya dapat dibuka dari jaringan kantor',
    ],
    'aplikasi nonaktif' => [
        fn () => [Application::factory()->for(Service::factory()->public())->create(['is_active' => false, 'url' => 'https://d.example.test']), null, '127.0.0.1'],
        AccessResult::Unavailable,
        'Layanan sedang tidak tersedia',
    ],
    'layanan nonaktif' => [
        fn () => [Application::factory()->for(Service::factory()->public()->inactive())->create(['url' => 'https://e.example.test']), null, '127.0.0.1'],
        AccessResult::Unavailable,
        'Layanan sedang tidak tersedia',
    ],
    'layanan terhapus' => [
        function () {
            $app = Application::factory()->for(Service::factory()->public())->create(['url' => 'https://f.example.test']);
            $app->service->delete();

            return [$app, null, '127.0.0.1'];
        },
        AccessResult::Unavailable,
        'Layanan sedang tidak tersedia',
    ],
]);

it('meneruskan aplikasi khusus kantor dari IP kantor (CIDR dan IPv6)', function (string $cidr, string $ip) {
    officeNetworks([$cidr]);
    $app = Application::factory()->for(Service::factory()->public()->officeOnly())->create(['url' => 'http://10.1.2.3/']);

    $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/go/'.$app->slug)->assertRedirect('http://10.1.2.3/');
})->with([
    'IPv4 tunggal' => ['203.0.113.10', '203.0.113.10'],
    'CIDR IPv4' => ['203.0.113.0/28', '203.0.113.14'],
    'CIDR IPv6' => ['2001:db8:abcd::/48', '2001:db8:abcd:12::1'],
]);

it('memeriksa login lebih dulu daripada jaringan kantor', function () {
    $app = Application::factory()->for(Service::factory()->officeOnly())->create();

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->get('/go/'.$app->slug)->assertRedirect(route('login'));

    expect(ClickLog::query()->sole()->result)->toBe(AccessResult::NeedLogin);
});

it('mengembalikan 404 untuk slug yang tidak pernah ada tanpa mencatat klik', function () {
    $this->get('/go/tidak-ada')->assertNotFound();

    expect(ClickLog::query()->count())->toBe(0);
});

it('memakai aturan aplikasi bila inherit_access mati (AC04)', function () {
    $service = Service::factory()->public()->create();
    $own = Application::factory()->for($service)->ownAccess(['requires_login' => true])->create(['url' => 'https://own.example.test']);

    $this->get('/go/'.$own->slug)->assertRedirect(route('login'));

    $restricted = Service::factory()->create(['allowed_roles' => ['pimpinan']]);
    $open = Application::factory()->for($restricted)->ownAccess(['requires_login' => false, 'allowed_roles' => null])->create(['url' => 'https://open.example.test']);

    $this->get('/go/'.$open->slug)->assertRedirect('https://open.example.test');
});

it('mengikuti aturan layanan bila inherit_access menyala (AC04)', function () {
    $service = Service::factory()->create(['allowed_roles' => ['pimpinan']]);
    $app = Application::factory()->for($service)->create(['inherit_access' => true, 'requires_login' => false, 'url' => 'https://ikut.example.test']);

    $this->actingAs(pegawai())->get('/go/'.$app->slug)->assertRedirect(route('access.denied'));

    expect(ClickLog::query()->sole()->result)->toBe(AccessResult::RoleDenied);
});

it('membatasi /go 60 permintaan per menit', function () {
    $app = Application::factory()->for(Service::factory()->public())->create(['url' => 'https://publik.example.test/']);

    for ($i = 0; $i < 60; $i++) {
        $this->get('/go/'.$app->slug)->assertRedirect();
    }

    $this->get('/go/'.$app->slug)->assertTooManyRequests();
});

it('menampilkan pesan umum bila /akses-ditolak dibuka langsung', function () {
    $this->get(route('access.denied'))->assertForbidden()->assertSee(__('access.generic'));
});
