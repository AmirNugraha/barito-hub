<?php

use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use App\Shared\Support\IdentifierHasher;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('mencatat auth.login.success dan memperbarui last_login_at saat login berhasil', function () {
    $admin = createAdministrator(['email' => 'admin@example.test', 'password' => 'sandi-benar-123', 'is_emergency_admin' => true]);

    $this->post('/masuk/darurat', ['email' => 'admin@example.test', 'password' => 'sandi-benar-123']);
    $this->post('/masuk/verifikasi', ['code' => AppAuthentication::make()->getCurrentCode($admin)]);

    $this->assertAuthenticatedAs($admin);

    $event = AppEvent::query()->where('event_type', 'auth.login.success')->sole();

    expect($event->outcome)->toBe(EventOutcome::Success)
        ->and($event->actor_id)->toBe($admin->id)
        ->and($event->actor_role)->toBe('administrator')
        ->and($event->ip_hash)->not->toBeNull()
        ->and($admin->fresh()?->last_login_at)->not->toBeNull();
});

it('mencatat auth.login.failed tanpa email mentah dan tanpa sandi', function () {
    createAdministrator(['email' => 'admin@example.test', 'password' => 'sandi-benar-123']);

    // Listener Shared menangani event Failed bawaan Laravel (misalnya Auth::attempt).
    expect(Auth::guard('web')->attempt(['email' => 'admin@example.test', 'password' => 'sandi-salah-999']))->toBeFalse();

    $this->assertGuest();

    $event = AppEvent::query()->where('event_type', 'auth.login.failed')->sole();
    $raw = json_encode($event->getAttributes(), JSON_THROW_ON_ERROR);

    expect($event->outcome)->toBe(EventOutcome::Failed)
        ->and($event->metadata['email_hash'] ?? null)->toBe(app(IdentifierHasher::class)->hash('admin@example.test'))
        ->and($event->metadata['reason'] ?? null)->toBe('invalid_credentials')
        ->and($raw)->not->toContain('admin@example.test')
        ->and($raw)->not->toContain('sandi-salah-999');
});

it('mencatat percobaan login dengan email yang tidak terdaftar', function () {
    // Listener Shared menangani event Failed bawaan Laravel (misalnya Auth::attempt).
    expect(Auth::guard('web')->attempt(['email' => 'tidak.ada@example.test', 'password' => 'apa-saja']))->toBeFalse();

    $event = AppEvent::query()->where('event_type', 'auth.login.failed')->sole();

    expect($event->actor_id)->toBeNull()
        ->and($event->metadata['reason'] ?? null)->toBe('unknown_user');
});
