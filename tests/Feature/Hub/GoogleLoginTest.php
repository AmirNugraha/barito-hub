<?php

use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\LoginLog;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Settings\LoginSettings;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;

/*
| AC02: login Google hanya untuk email terverifikasi yang terdaftar dan aktif.
| Penolakan tercatat di login_logs (email tersamar) dan app_events.
*/

beforeEach(function () {
    seedReferenceData();
});

function fakeGoogle(array $attributes = [], bool $verified = true): void
{
    $attributes = ['id' => 'google-123', 'email' => 'budi.santoso@example.com', 'name' => 'Budi', ...$attributes];

    Socialite::fake('google', GoogleUser::fake([...$attributes])->setRaw([...$attributes, 'email_verified' => $verified]));
}

it('mengarahkan ke Google dengan cakupan openid email profile saja', function () {
    config(['services.google.client_id' => 'client-uji', 'services.google.client_secret' => 'rahasia-uji', 'services.google.redirect' => '/auth/google/callback']);

    $location = $this->get('/auth/google/redirect')->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

    expect($location)->toStartWith('https://accounts.google.com/')
        ->and(explode(' ', $query['scope']))->toEqualCanonicalizing(['openid', 'email', 'profile']);
});

it('memasukkan pegawai terdaftar, menyimpan google_id, dan kembali ke aplikasi yang dituju', function () {
    $user = createUserWithRole('pegawai', ['email' => 'budi.santoso@example.com']);
    $app = Application::factory()->for(Service::factory())->create(['url' => 'https://tujuan.example.test']);
    fakeGoogle();

    $this->get('/go/'.$app->slug)->assertRedirect(route('login'));
    $this->get('/auth/google/callback')->assertRedirect(url('/go/'.$app->slug));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBe('google-123')
        ->and(LoginLog::query()->sole())
        ->success->toBeTrue()
        ->method->toBe('google')
        ->email_masked->toBe('bu***@example.com')
        ->and(AppEvent::query()->where('event_type', 'auth.login.success')->count())->toBe(1);

    $this->get('/go/'.$app->slug)->assertRedirect('https://tujuan.example.test');
});

it('mencocokkan login berikutnya dengan google_id walau email Google berganti', function () {
    $user = createUserWithRole('pegawai', ['email' => 'lama@example.com', 'google_id' => 'google-123']);
    fakeGoogle(['email' => 'baru@example.com']);

    $this->get('/auth/google/callback')->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->email)->toBe('lama@example.com');
});

it('menolak login dan mencatat alasannya', function (Closure $setup, string $reason, string $message) {
    $setup();

    $this->get('/auth/google/callback')->assertRedirect(route('access.denied'));
    $this->get(route('access.denied'))->assertForbidden()->assertSee($message);

    $this->assertGuest();
    $log = LoginLog::query()->sole();
    expect($log->success)->toBeFalse()
        ->and($log->reason)->toBe($reason)
        ->and($log->email_hash)->toHaveLength(64)
        ->and($log->email_masked)->not->toContain('budi.santoso');

    $event = AppEvent::query()->where('event_type', 'auth.login.failed')->sole();
    expect($event->outcome)->toBe(EventOutcome::Failed)
        ->and($event->metadata)->toMatchArray(['method' => 'google', 'reason' => $reason])
        ->and(json_encode($event->metadata))->not->toContain('budi.santoso');
})->with([
    'tidak terdaftar' => [fn () => fakeGoogle(), 'not_registered', 'Email Anda belum terdaftar, hubungi staf IT'],
    'nonaktif' => [function () {
        createUserWithRole('pegawai', ['email' => 'budi.santoso@example.com', 'is_active' => false]);
        fakeGoogle();
    }, 'inactive', 'Akun Anda tidak aktif'],
    'email belum terverifikasi' => [function () {
        createUserWithRole('pegawai', ['email' => 'budi.santoso@example.com']);
        fakeGoogle(verified: false);
    }, 'email_unverified', 'belum terverifikasi'],
    'google_id berbeda' => [function () {
        createUserWithRole('pegawai', ['email' => 'budi.santoso@example.com', 'google_id' => 'google-lain']);
        fakeGoogle();
    }, 'google_id_mismatch', 'tidak cocok'],
    'login Google dimatikan' => [function () {
        createUserWithRole('pegawai', ['email' => 'budi.santoso@example.com']);
        $settings = app(LoginSettings::class);
        $settings->google_enabled = false;
        $settings->save();
        fakeGoogle();
    }, 'google_disabled', 'dinonaktifkan'],
]);

it('mencatat kegagalan bila Google membatalkan atau state tidak cocok', function () {
    Socialite::shouldReceive('driver->user')->andThrow(new RuntimeException('state'));

    $this->get('/auth/google/callback')->assertRedirect(route('access.denied'));

    expect(LoginLog::query()->sole()->reason)->toBe('google_failed');
});

it('menyembunyikan tombol Google bila login Google dimatikan', function () {
    $settings = app(LoginSettings::class);
    $settings->google_enabled = false;
    $settings->save();

    $this->get('/masuk')->assertOk()->assertSee(__('login.google_disabled'))->assertDontSee(route('login.google'));
    $this->get('/auth/google/redirect')->assertRedirect(route('access.denied'));
});

it('menampilkan halaman /masuk dan menautkan login Google', function () {
    $this->get('/masuk')->assertOk()->assertSee(__('login.google_button'))->assertSee(route('login.google'));
});

it('mengeluarkan pengguna dan mencatat auth.logout', function () {
    $user = createUserWithRole('pegawai');

    $this->actingAs($user)->post('/keluar')->assertRedirect(route('home'));

    $this->assertGuest();
    expect(AppEvent::query()->where('event_type', 'auth.logout')->sole()->actor_id)->toBe($user->id);
});

it('membatasi percobaan login Google 5 per menit per sesi', function () {
    fakeGoogle();
    $this->withCookie(config('session.cookie'), Str::random(40));

    for ($i = 0; $i < 5; $i++) {
        $this->get('/auth/google/callback')->assertRedirect();
    }

    $this->get('/auth/google/callback')->assertTooManyRequests();
});

it('membatasi percobaan login Google 30 per menit per IP walau sesi berganti', function () {
    fakeGoogle();

    for ($i = 0; $i < 30; $i++) {
        $this->get('/auth/google/callback')->assertRedirect();
    }

    $this->get('/auth/google/callback')->assertTooManyRequests();
});
