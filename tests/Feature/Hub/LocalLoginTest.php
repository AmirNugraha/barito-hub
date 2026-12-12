<?php

use App\Modules\Hub\Auth\LocalLogin;
use App\Modules\Hub\Filament\Pages\LeaderDashboard;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\User;
use Database\Seeders\DemoUserSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
| ADR 0012: akun uji per peran di /masuk/uji, khusus APP_ENV local/testing
| dan HUB_LOCAL_LOGIN=true. TOTP tetap diminta untuk peran yang wajib.
*/

beforeEach(function () {
    config(['hub.local_login.enabled' => true]);
    $this->seed(DemoUserSeeder::class);
});

function demoUser(string $key): User
{
    return User::query()->where('email', $key.'@'.LocalLogin::DOMAIN)->sole();
}

function loginAsDemo(string $key): TestResponse
{
    return test()->post(route('login.local.store'), ['account' => demoUser($key)->public_id]);
}

it('membuat satu akun uji per peran dengan TOTP untuk staf', function () {
    expect(User::query()->where('email', 'like', '%@'.LocalLogin::DOMAIN)->count())->toBe(count(DemoUserSeeder::ACCOUNTS));

    foreach (DemoUserSeeder::ACCOUNTS as $account) {
        $user = demoUser($account['key']);

        expect($user->hasRole($account['role']))->toBeTrue()
            ->and($user->unit?->code)->toBe($account['unit'])
            ->and($user->is_active)->toBe($account['active'] ?? true)
            ->and($user->hasAppAuthentication())->toBe($user->requiresTwoFactor());
    }

    expect(Service::query()->where('slug', 'keuangan')->first()?->operators()->whereKey(demoUser('operator.layanan')->id)->exists() ?? true)->toBeTrue();
});

it('aman dijalankan ulang tanpa mengganti rahasia TOTP', function () {
    $secret = demoUser('administrator')->two_factor_secret;

    $this->seed(DemoUserSeeder::class);

    expect(User::query()->where('email', 'like', '%@'.LocalLogin::DOMAIN)->count())->toBe(count(DemoUserSeeder::ACCOUNTS))
        ->and(demoUser('administrator')->two_factor_secret)->toBe($secret);
});

it('menolak membuat akun uji di produksi', function () {
    DB::table('users')->where('email', 'like', '%@'.LocalLogin::DOMAIN)->delete();
    app()->detectEnvironment(fn () => 'production');

    app(DemoUserSeeder::class)->run();

    expect(User::query()->where('email', 'like', '%@'.LocalLogin::DOMAIN)->count())->toBe(0);
});

it('menampilkan daftar akun uji dan tautannya di halaman masuk', function () {
    $this->get(route('login'))->assertOk()->assertSee(__('login.local.link'));

    $this->get(route('login.local'))
        ->assertOk()
        ->assertSee('Uji Administrator')
        ->assertSee('Uji Pegawai PK')
        ->assertSee('data-totp="ya"', false);
});

it('tidak tersedia bila HUB_LOCAL_LOGIN mati atau di luar lingkungan lokal', function (Closure $disable) {
    // Di luar APP_ENV testing CSRF kembali aktif; dimatikan agar yang diuji adalah penolakan 404.
    $this->withoutMiddleware(PreventRequestForgery::class);
    $disable();

    $this->get(route('login'))->assertOk()->assertDontSee(__('login.local.link'));
    $this->get(route('login.local'))->assertNotFound();
    loginAsDemo('pegawai')->assertNotFound();
    $this->assertGuest();
})->with([
    'flag mati' => [fn () => config(['hub.local_login.enabled' => false])],
    'produksi' => [fn () => app()->detectEnvironment(fn () => 'production')],
    'staging' => [fn () => app()->detectEnvironment(fn () => 'staging')],
]);

it('memasukkan pegawai tanpa TOTP dan mencatatnya di login_logs', function () {
    loginAsDemo('pegawai')->assertRedirect(route('home'));

    $this->assertAuthenticatedAs(demoUser('pegawai'));
    expect(DB::table('login_logs')->where('method', 'local_test')->where('success', true)->count())->toBe(1);
});

it('tetap meminta TOTP untuk staf, lalu membuka panel sesuai peran', function () {
    $admin = demoUser('administrator');

    loginAsDemo('administrator')->assertRedirect(route('login.two-factor'));
    $this->assertGuest();

    $this->post(route('login.two-factor.store'), ['code' => app(LocalLogin::class)->currentCode($admin)]);

    $this->assertAuthenticatedAs($admin);
    $this->get('/admin')->assertOk();
});

it('membuka dashboard pimpinan bagi akun pimpinan setelah TOTP', function () {
    $leader = demoUser('pimpinan.balai');

    loginAsDemo('pimpinan.balai');
    $this->post(route('login.two-factor.store'), ['code' => AppAuthentication::make()->getCurrentCode($leader)]);

    $this->assertAuthenticatedAs($leader);
    $this->get(LeaderDashboard::getUrl(panel: 'admin'))->assertOk();
});

it('menolak akun nonaktif dan akun yang bukan akun uji', function () {
    loginAsDemo('nonaktif')->assertSessionHasErrors('account');
    $this->assertGuest();

    $real = User::factory()->create(['email' => 'pegawai.sungguhan@example.test']);
    $this->post(route('login.local.store'), ['account' => $real->public_id])->assertSessionHasErrors('account');
    $this->post(route('login.local.store'), ['account' => 'bukan-ulid'])->assertSessionHasErrors('account');
    $this->assertGuest();

    expect(DB::table('login_logs')->where('method', 'local_test')->where('success', false)->count())->toBe(3);
});

it('mengakhiri sesi lama saat berpindah akun', function () {
    loginAsDemo('pegawai');
    $this->assertAuthenticatedAs(demoUser('pegawai'));

    $this->get(route('login.local'))->assertOk()->assertSee(__('login.local.current', ['name' => 'Uji Pegawai PK']));

    loginAsDemo('operator.bmn')->assertRedirect(route('login.two-factor'));
    $this->assertGuest();
});

it('tidak menampilkan kode TOTP untuk akun sungguhan', function () {
    $real = User::factory()->administrator()->withTwoFactor()->create();

    expect(app(LocalLogin::class)->currentCode($real))->toBeNull();
});

it('tidak pernah dinyalakan di contoh konfigurasi produksi', function () {
    $production = (string) file_get_contents(base_path('.env.production.example'));

    expect($production)->toContain('APP_ENV=production')
        ->not->toMatch('/^HUB_LOCAL_LOGIN\s*=\s*(true|1)/mi');
});
