<?php

use App\Modules\Hub\Filament\Resources\Users\Pages\ListUsers;
use App\Modules\Hub\Models\LoginLog;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;

/*
| AC07: TOTP wajib untuk administrator dan operator. Pengguna yang sudah punya
| TOTP harus lolos /masuk/verifikasi; akun darurat butuh sandi dan TOTP.
*/

beforeEach(function () {
    seedReferenceData();
});

function googleAs(User $user): void
{
    $attributes = ['id' => 'g-'.$user->id, 'email' => $user->email, 'name' => $user->name];
    Socialite::fake('google', GoogleUser::fake($attributes)->setRaw([...$attributes, 'email_verified' => true]));
}

function currentTotp(User $user): string
{
    return AppAuthentication::make()->getCurrentCode($user);
}

it('mengarahkan administrator dan operator tanpa TOTP ke halaman setup', function (string $role) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)->get('/admin')->assertRedirect('/admin/multi-factor-authentication/set-up');
    $this->actingAs($user)->get('/admin/multi-factor-authentication/set-up')->assertOk();
})->with([User::ROLE_ADMINISTRATOR, User::ROLE_SERVICE_OPERATOR]);

it('meminta kode TOTP setelah Google bila pengguna sudah mengaktifkannya', function () {
    $admin = createAdministrator();
    googleAs($admin);

    $this->get('/auth/google/callback')->assertRedirect(route('login.two-factor'));
    $this->assertGuest();
    $this->get('/masuk/verifikasi')->assertOk()->assertSee(__('login.two_factor.intro'));

    $this->post('/masuk/verifikasi', ['code' => currentTotp($admin)])->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($admin);
    $this->get('/admin')->assertOk();
    expect(LoginLog::query()->where('success', true)->sole()->method)->toBe('google');
});

it('menolak kode TOTP yang salah dan mencatatnya', function () {
    $admin = createAdministrator();
    googleAs($admin);
    $this->get('/auth/google/callback');

    $this->from('/masuk/verifikasi')->post('/masuk/verifikasi', ['code' => '000000'])
        ->assertRedirect('/masuk/verifikasi')
        ->assertSessionHasErrors(['code' => __('login.two_factor.invalid')]);

    $this->assertGuest();
    expect(LoginLog::query()->where('reason', 'mfa_invalid')->sole()->user_id)->toBe($admin->id)
        ->and(AppEvent::query()->where('event_type', 'auth.login.failed')->sole()->metadata)
        ->toMatchArray(['reason' => 'mfa_invalid', 'method' => 'google'])
        ->not->toHaveKey('code');
});

it('menolak kode TOTP yang sama dipakai dua kali', function () {
    $admin = createAdministrator();
    $code = currentTotp($admin);

    googleAs($admin);
    $this->get('/auth/google/callback');
    $this->post('/masuk/verifikasi', ['code' => $code]);
    $this->assertAuthenticatedAs($admin);
    $this->post('/keluar');

    $this->get('/auth/google/callback');
    $this->post('/masuk/verifikasi', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest();
});

it('menerima kode pemulihan sekali pakai', function () {
    $admin = createAdministrator();
    googleAs($admin);

    $this->get('/auth/google/callback');
    $this->post('/masuk/verifikasi', ['code' => 'kode-pulih-1'])->assertRedirect();
    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->two_factor_recovery_codes)->toHaveCount(1);
});

it('membatalkan verifikasi yang lewat dari 5 menit', function () {
    $admin = createAdministrator();
    googleAs($admin);
    $this->get('/auth/google/callback');

    $this->travel(6)->minutes();

    $this->post('/masuk/verifikasi', ['code' => currentTotp($admin)])->assertRedirect(route('access.denied'));
    $this->assertGuest();
    expect(LoginLog::query()->sole()->reason)->toBe('mfa_expired');
});

it('mengarahkan /masuk/verifikasi ke /masuk bila tidak ada login yang menunggu', function () {
    $this->get('/masuk/verifikasi')->assertRedirect(route('login'));
});

it('langsung memasukkan pegawai yang belum mengaktifkan TOTP', function () {
    $user = createUserWithRole('pegawai');
    googleAs($user);

    $this->get('/auth/google/callback')->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

describe('akun darurat', function () {
    it('membuat akun lewat perintah dengan sandi minimal 12 karakter yang tampil sekali', function () {
        expect(Artisan::call('hub:emergency-admin', ['email' => 'darurat@example.com']))->toBe(0);

        preg_match('/Sandi .*: (\S+)/', Artisan::output(), $match);
        $user = User::query()->where('email', 'darurat@example.com')->sole();

        expect($match[1] ?? '')->toHaveLength(20)
            ->and(Hash::check($match[1], (string) $user->password))->toBeTrue()
            ->and($user->is_emergency_admin)->toBeTrue()
            ->and($user->isAdministrator())->toBeTrue()
            ->and(AppEvent::query()->where('event_type', 'user.emergency_admin_set')->count())->toBe(1);
    });

    it('menolak akun darurat kedua kecuali dengan --replace', function () {
        Artisan::call('hub:emergency-admin', ['email' => 'satu@example.com']);

        expect(Artisan::call('hub:emergency-admin', ['email' => 'dua@example.com']))->toBe(1)
            ->and(Artisan::call('hub:emergency-admin', ['email' => 'dua@example.com', '--replace' => true]))->toBe(0)
            ->and(User::query()->where('is_emergency_admin', true)->pluck('email')->all())->toBe(['dua@example.com']);
    });

    it('meminta sandi lalu TOTP sebelum membuka panel', function () {
        $admin = User::factory()->emergencyAdmin()->withTwoFactor()->create(['password' => 'Sandi-Darurat-123!']);

        $this->get('/masuk/darurat')->assertOk();
        $this->post('/masuk/darurat', ['email' => $admin->email, 'password' => 'Sandi-Darurat-123!'])
            ->assertRedirect(route('login.two-factor'));
        $this->assertGuest();

        $this->post('/masuk/verifikasi', ['code' => currentTotp($admin)]);
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
        expect(LoginLog::query()->where('success', true)->sole()->method)->toBe('emergency');
    });

    it('menolak sandi salah dan administrator biasa', function () {
        $regular = User::factory()->administrator()->withTwoFactor()->create(['password' => 'Sandi-Darurat-123!']);
        $emergency = User::factory()->emergencyAdmin()->withTwoFactor()->create(['password' => 'Sandi-Darurat-123!']);

        $this->from('/masuk/darurat')->post('/masuk/darurat', ['email' => $regular->email, 'password' => 'Sandi-Darurat-123!'])
            ->assertSessionHasErrors('email');
        $this->from('/masuk/darurat')->post('/masuk/darurat', ['email' => $emergency->email, 'password' => 'salah-salah-salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        expect(LoginLog::query()->where('reason', 'invalid_credentials')->count())->toBe(2)
            ->and(json_encode(AppEvent::query()->pluck('metadata')))->not->toContain('Sandi-Darurat');
    });

    it('membatasi percobaan sandi 5 per menit per IP', function () {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk/darurat', ['email' => 'x@example.com', 'password' => 'salah-salah-salah']);
        }

        $this->post('/masuk/darurat', ['email' => 'x@example.com', 'password' => 'salah-salah-salah'])->assertTooManyRequests();
    });
});

it('mereset 2FA pengguna lewat panel dan mencatat user.mfa_reset', function () {
    $admin = createAdministrator();
    $operator = createUserWithRole(User::ROLE_SERVICE_OPERATOR);
    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('resetTwoFactor')->table($operator));

    expect($operator->fresh()->hasAppAuthentication())->toBeFalse()
        ->and(AppEvent::query()->where('event_type', 'user.mfa_reset')->sole()->subject_id)->toBe((string) $operator->id);

    $this->actingAs($operator->fresh())->get('/admin')->assertRedirect('/admin/multi-factor-authentication/set-up');
});
