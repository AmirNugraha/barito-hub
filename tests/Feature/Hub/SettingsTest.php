<?php

use App\Modules\Hub\Actions\Services\CreateService;
use App\Modules\Hub\Actions\Settings\UpdateGroupSettings;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Filament\Pages\Settings;
use App\Modules\Hub\Infrastructure\HostResolver;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\ClickLog;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Settings\AccessDefaultSettings;
use App\Modules\Hub\Settings\LoginSettings;
use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| AC05: perubahan IP kantor dan aturan bawaan langsung berlaku tanpa deploy.
| Menu Pengaturan khusus administrator.
*/

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');
});

function fakeResolver(array $addresses): void
{
    app()->instance(HostResolver::class, new class($addresses) implements HostResolver
    {
        public function __construct(public array $addresses) {}

        public function resolve(string $host): array
        {
            return $this->addresses;
        }
    });
}

function officeApp(): Application
{
    return Application::factory()->for(Service::factory()->public()->officeOnly())->create(['url' => 'http://10.1.2.3/']);
}

function settingsForm(array $overrides = []): array
{
    return [
        'ddns_host' => null,
        'manual_networks' => [],
        'requires_login' => true,
        'network_scope' => 'anywhere',
        'google_enabled' => true,
        'session_lifetime' => 120,
        'click_log_retention_months' => 12,
        'login_log_retention_months' => 12,
        'event_retention_months' => 12,
        'institution_name' => 'BPDAS Barito',
        'footer_text' => null,
        'privacy_url' => null,
        ...$overrides,
    ];
}

it('hanya bisa dibuka administrator', function () {
    $this->actingAs(createUserWithRole(User::ROLE_SERVICE_OPERATOR))->get('/admin/pengaturan')->assertForbidden();
    $this->actingAs(createAdministrator())->get('/admin/pengaturan')->assertOk()->assertSee(__('settings.tabs.office_network'));
});

it('menolak operator yang memanggil Action pengaturan langsung', function () {
    $operator = createUserWithRole(User::ROLE_SERVICE_OPERATOR);

    app(UpdateGroupSettings::class)($operator, 'login', ['google_enabled' => false, 'session_lifetime' => 60]);
})->throws(AuthorizationException::class);

it('menyimpan CIDR kantor yang langsung berlaku untuk /go (AC05)', function () {
    $this->actingAs(createAdministrator());
    $app = officeApp();
    $undo = Repeater::fake();

    Livewire::test(Settings::class)
        ->fillForm(settingsForm(['manual_networks' => [['cidr' => '203.0.113.0/28', 'label' => 'Kantor']]]))
        ->call('save')
        ->assertHasNoFormErrors();
    $undo();

    expect(app(OfficeNetworkSettings::class)->manual_networks)->toBe([['cidr' => '203.0.113.0/28', 'label' => 'Kantor']])
        ->and(AppEvent::query()->where('event_type', 'settings.changed')->sole()->metadata)
        ->toMatchArray(['group' => 'office_network', 'changed_fields' => ['manual_networks']])
        ->and(Activity::query()->where('log_name', 'settings')->count())->toBe(1);

    auth()->logout();
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/go/'.$app->slug)->assertRedirect('http://10.1.2.3/');
});

it('menolak CIDR yang tidak valid', function (string $cidr) {
    $this->actingAs(createAdministrator());
    $undo = Repeater::fake();

    Livewire::test(Settings::class)
        ->fillForm(settingsForm(['manual_networks' => [['cidr' => $cidr, 'label' => null]]]))
        ->call('save')
        ->assertHasFormErrors();
    $undo();

    expect(app(OfficeNetworkSettings::class)->manual_networks)->toBe([]);
})->with(['bukan-ip', '203.0.113.0/33', '300.1.1.1', '2001:db8::/129']);

it('menampilkan 2FA sebagai wajib dan terkunci', function () {
    $this->actingAs(createAdministrator());

    Livewire::test(Settings::class)
        ->assertFormFieldIsDisabled('two_factor_required')
        ->assertFormSet(['two_factor_required' => true]);
});

it('memakai aturan bawaan baru untuk layanan yang dibuat sesudahnya (AC05)', function () {
    $admin = createAdministrator();
    $this->actingAs($admin);

    Livewire::test(Settings::class)
        ->fillForm(settingsForm(['requires_login' => false, 'network_scope' => 'office_only']))
        ->call('save')
        ->assertHasNoFormErrors();

    $service = app(CreateService::class)($admin, new ServiceData(name: 'Layanan Baru'));

    expect(app(AccessDefaultSettings::class)->network_scope)->toBe('office_only')
        ->and($service->requires_login)->toBeFalse()
        ->and($service->network_scope)->toBe(NetworkScope::OfficeOnly);
});

it('menerapkan lama sesi dari Pengaturan', function () {
    $settings = app(LoginSettings::class);
    $settings->session_lifetime = 45;
    $settings->save();

    $this->get('/');

    expect(config('session.lifetime'))->toBe(45);
});

it('memvalidasi isian kelompok lain', function () {
    $this->actingAs(createAdministrator());

    Livewire::test(Settings::class)
        ->fillForm(settingsForm(['session_lifetime' => 5, 'privacy_url' => 'http://tidak-aman.example.test']))
        ->call('save')
        ->assertHasFormErrors(['session_lifetime', 'privacy_url']);
});

describe('DDNS', function () {
    beforeEach(function () {
        $settings = app(OfficeNetworkSettings::class);
        $settings->ddns_host = 'kantor.ddns.example.test';
        $settings->save();
    });

    it('memperbarui IP kantor dari DDNS dan mencatat perubahan sekali (AC05)', function () {
        fakeResolver(['198.51.100.20']);
        $app = officeApp();

        Artisan::call('hub:refresh-office-ip');
        Artisan::call('hub:refresh-office-ip');

        $settings = app(OfficeNetworkSettings::class)->refresh();
        expect($settings->ddns_ip)->toBe('198.51.100.20')
            ->and($settings->ddns_resolved_at)->not->toBeNull()
            ->and(AppEvent::query()->where('event_type', 'office_ip.changed')->count())->toBe(1);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])->get('/go/'.$app->slug)->assertRedirect('http://10.1.2.3/');

        fakeResolver(['198.51.100.21']);
        Artisan::call('hub:refresh-office-ip');

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])->get('/go/'.$app->slug)->assertRedirect(route('access.denied'));
        expect(AppEvent::query()->where('event_type', 'office_ip.changed')->count())->toBe(2);
    });

    it('mempertahankan IP terakhir bila DDNS gagal dibaca', function () {
        fakeResolver(['198.51.100.20']);
        Artisan::call('hub:refresh-office-ip');
        fakeResolver([]);
        Artisan::call('hub:refresh-office-ip');

        expect(app(OfficeNetworkSettings::class)->refresh()->ddns_ip)->toBe('198.51.100.20')
            ->and(AppEvent::query()->where('event_type', 'office_ip.refresh_failed')->count())->toBe(1);
    });

    it('menghapus IP lama saat nama host diganti dan bisa diperbarui dari panel', function () {
        fakeResolver(['198.51.100.20']);
        Artisan::call('hub:refresh-office-ip');
        $this->actingAs(createAdministrator());

        Livewire::test(Settings::class)
            ->fillForm(settingsForm(['ddns_host' => 'baru.ddns.example.test']))
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(OfficeNetworkSettings::class)->ddns_ip)->toBeNull();

        fakeResolver(['198.51.100.30']);
        Livewire::test(Settings::class)->callAction('refreshDdns')->assertNotified();

        expect(app(OfficeNetworkSettings::class)->refresh()->ddns_ip)->toBe('198.51.100.30');
    });

    it('dijadwalkan setiap 5 menit', function () {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'hub:refresh-office-ip'));

        expect($event)->not->toBeNull()->and($event->expression)->toBe('*/5 * * * *');
    });
});

it('menambahkan IP saat ini sementara lalu kedaluwarsa (AC05)', function () {
    $this->actingAs(createAdministrator());
    $app = officeApp();

    Livewire::test(Settings::class)
        ->callAction('addCurrentIp', data: ['hours' => 1, 'label' => 'Rapat lapangan'])
        ->assertHasNoActionErrors();

    $entry = app(OfficeNetworkSettings::class)->temporary_ips[0];
    expect($entry)->toMatchArray(['ip' => '127.0.0.1', 'label' => 'Rapat lapangan'])
        ->and(AppEvent::query()->where('event_type', 'office_ip.temporary_added')->count())->toBe(1);

    auth()->logout();
    $this->get('/go/'.$app->slug)->assertRedirect('http://10.1.2.3/');

    $this->travel(61)->minutes();
    $this->get('/go/'.$app->slug)->assertRedirect(route('access.denied'));
    expect(ClickLog::query()->latest('id')->first()->result)->toBe(AccessResult::OutsideOffice);
});

it('menghapus IP sementara', function () {
    $this->actingAs(createAdministrator());

    Livewire::test(Settings::class)->callAction('addCurrentIp', data: ['hours' => 8]);
    Livewire::test(Settings::class)->callAction('removeTemporaryIp', data: ['ip' => '127.0.0.1']);

    expect(app(OfficeNetworkSettings::class)->temporary_ips)->toBe([])
        ->and(AppEvent::query()->where('event_type', 'office_ip.temporary_removed')->count())->toBe(1);
});
