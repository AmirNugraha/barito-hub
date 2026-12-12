<?php

use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Logging\RedactSensitiveData;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Support\Facades\Route;
use Monolog\Level;
use Monolog\LogRecord;

/*
| AC11: header keamanan, HTTPS, rate limit, eror umum. Ditambah kontrol sesi
| dan log (BSSN 4/2021 kategori b, f, m).
*/

beforeEach(function () {
    seedReferenceData();
});

function cspNonce(string $csp): string
{
    preg_match("/'nonce-([^']+)'/", $csp, $match);

    return $match[1] ?? '';
}

describe('header keamanan', function () {
    it('memasang header keamanan di halaman publik', function (string $path) {
        $response = $this->get($path);
        $csp = (string) $response->headers->get('Content-Security-Policy');

        expect($csp)->toContain("default-src 'self'")
            ->toContain("frame-ancestors 'none'")
            ->toContain("object-src 'none'")
            ->toContain("base-uri 'self'")
            ->and(cspNonce($csp))->not->toBe('')
            ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($response->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
            ->and($response->headers->get('Permissions-Policy'))->toContain('camera=()')
            ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
    })->with(['/', '/masuk', '/tentang', '/akses-ditolak', '/tidak-ada']);

    it('memberi nonce yang sama pada skrip Livewire dan header CSP', function () {
        $response = $this->get('/');
        $nonce = cspNonce((string) $response->headers->get('Content-Security-Policy'));

        preg_match_all('/<script\b[^>]*>/', $response->getContent(), $scripts);

        expect($scripts[0])->not->toBeEmpty();

        foreach ($scripts[0] as $tag) {
            expect($tag)->toContain('nonce="'.$nonce.'"');
        }
    });

    it('menjalankan panel Filament dengan CSP tanpa sumber luar', function () {
        $this->actingAs(createAdministrator());

        $response = $this->get('/admin')->assertOk();
        $nonce = cspNonce((string) $response->headers->get('Content-Security-Policy'));
        preg_match_all('/<script\b(?![^>]*\btype="application\/json")[^>]*>/', $response->getContent(), $scripts);

        expect(count($scripts[0]))->toBeGreaterThan(3);

        foreach ($scripts[0] as $tag) {
            expect($tag)->toContain('nonce="'.$nonce.'"');
        }

        expect($response->getContent())
            ->not->toContain('fonts.bunny.net')
            ->not->toContain('ui-avatars.com')
            ->toContain('fonts/filament/filament/inter/index.css')
            ->toContain('data:image/svg+xml;base64,');
    });

    it('memasang HSTS hanya pada HTTPS', function () {
        $response = $this->get('https://localhost/');

        expect($response->headers->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains');
    });

    it('mengalihkan HTTP ke HTTPS dengan 301 bila force_https aktif, kecuali /up', function () {
        config(['hub.force_https' => true]);

        $this->get('http://localhost/layanan/x?src=qr')->assertStatus(301)->assertRedirect('https://localhost/layanan/x?src=qr');
        $this->get('http://localhost/up')->assertOk();
        $this->get('https://localhost/')->assertOk();
    });
});

describe('sesi', function () {
    it('memakai cookie HttpOnly dan SameSite=Lax, Secure bila diwajibkan', function () {
        config(['session.secure' => true]);

        $cookie = collect($this->get('https://localhost/masuk')->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

        expect($cookie)->not->toBeNull()
            ->and($cookie->isHttpOnly())->toBeTrue()
            ->and($cookie->getSameSite())->toBe('lax')
            ->and($cookie->isSecure())->toBeTrue()
            ->and(config('session.encrypt'))->toBeTrue();
    });

    it('memperbarui ID sesi setelah login lolos TOTP', function () {
        $admin = createAdministrator(['password' => 'Sandi-Darurat-123!', 'is_emergency_admin' => true]);

        $this->get('/masuk/darurat');
        $before = session()->getId();
        $this->post('/masuk/darurat', ['email' => $admin->email, 'password' => 'Sandi-Darurat-123!']);
        $this->post('/masuk/verifikasi', ['code' => AppAuthentication::make()->getCurrentCode($admin)]);

        $this->assertAuthenticatedAs($admin);
        expect(session()->getId())->not->toBe($before);
    });

    it('tidak mengembalikan kode TOTP ke form setelah gagal', function () {
        $admin = createAdministrator(['password' => 'Sandi-Darurat-123!', 'is_emergency_admin' => true]);
        $this->post('/masuk/darurat', ['email' => $admin->email, 'password' => 'Sandi-Darurat-123!']);

        $this->post('/masuk/verifikasi', ['code' => '123456'])->assertSessionHasErrors('code');

        expect(session()->getOldInput('code'))->toBeNull();
    });
});

describe('rate limit', function () {
    it('membatasi /go 60 per menit dan login sandi 5 per menit', function () {
        $app = Application::factory()->for(Service::factory()->public())->create();

        for ($i = 0; $i < 60; $i++) {
            $this->get('/go/'.$app->slug);
        }
        $this->get('/go/'.$app->slug)->assertTooManyRequests();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk/darurat', ['email' => 'x@example.com', 'password' => 'salah-salah-salah']);
        }
        $this->post('/masuk/darurat', ['email' => 'x@example.com', 'password' => 'salah-salah-salah'])->assertTooManyRequests();
    });
});

describe('eror dan log', function () {
    it('menampilkan pesan eror umum tanpa detail eksepsi dan mencatat system.error', function () {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_uji/eror', fn () => throw new RuntimeException('rahasia budi.santoso@example.com'));

        $this->get('/_uji/eror')
            ->assertStatus(500)
            ->assertSee(__('errors.500.title'))
            ->assertDontSee('rahasia')
            ->assertDontSee('RuntimeException');

        $event = AppEvent::query()->where('event_type', 'system.error')->sole();
        expect($event->metadata)->toEqual(['exception' => 'RuntimeException'])
            ->and(json_encode($event->getAttributes()))->not->toContain('budi.santoso');
    });

    it('mencatat system.error paling banyak sekali per menit per kelas', function () {
        Route::middleware('web')->get('/_uji/eror', fn () => throw new LogicException('x'));

        $this->get('/_uji/eror');
        $this->get('/_uji/eror');

        expect(AppEvent::query()->where('event_type', 'system.error')->count())->toBe(1);
    });

    it('menampilkan halaman 404 berbahasa Indonesia', function () {
        $this->get('/tidak-ada-halaman')->assertNotFound()->assertSee(__('errors.404.title'));
    });

    it('bawaan APP_DEBUG mati dan contoh .env produksi mematikannya', function () {
        $production = (string) file_get_contents(base_path('.env.production.example'));

        expect($production)->toContain("APP_ENV=production\n")
            ->toContain("APP_DEBUG=false\n")
            ->toContain("SESSION_SECURE_COOKIE=true\n")
            ->toContain("FORCE_HTTPS=true\n")
            ->not->toMatch('/^(APP_KEY|DB_PASSWORD|GOOGLE_CLIENT_SECRET|BACKUP_ARCHIVE_PASSWORD)=\S+/m');

        $config = require base_path('config/app.php');
        expect($config['debug'])->toBeBool();
    });

    it('menyembunyikan rahasia dan menyamarkan email di log', function () {
        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'uji',
            level: Level::Warning,
            message: 'Login gagal untuk budi.santoso@example.com',
            context: ['password' => 'Sandi-123!', 'code' => '123456', 'nested' => ['api_token' => 'abc', 'email' => 'siti@example.com'], 'service' => 'persuratan'],
        );

        $clean = (new RedactSensitiveData)->process($record);

        expect($clean->message)->toBe('Login gagal untuk bu***@example.com')
            ->and($clean->context)->toBe([
                'password' => '[disembunyikan]',
                'code' => '[disembunyikan]',
                'nested' => ['api_token' => '[disembunyikan]', 'email' => 'si***@example.com'],
                'service' => 'persuratan',
            ]);
    });

    it('memasang penyamar log di channel berkas', function () {
        foreach (['single', 'daily', 'stderr'] as $channel) {
            expect(config("logging.channels.{$channel}.tap"))->toContain(RedactSensitiveData::class);
        }
    });
});

it('tidak lagi mengirim nama pegawai ke layanan avatar luar', function () {
    $user = User::factory()->create(['name' => 'Budi Santoso']);
    $url = Filament\Facades\Filament::getUserAvatarUrl($user);

    expect($url)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(substr($url, 26)))->toContain('>BS<');
});
