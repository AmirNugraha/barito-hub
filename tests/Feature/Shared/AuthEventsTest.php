<?php

use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use App\Shared\Support\IdentifierHasher;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
});

it('mencatat auth.login.success dan memperbarui last_login_at saat login /admin berhasil', function () {
    $admin = createAdministrator(['email' => 'admin@example.test', 'password' => 'sandi-benar-123']);

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin@example.test', 'password' => 'sandi-benar-123'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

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

    Livewire::test(Login::class)
        ->fillForm(['email' => 'admin@example.test', 'password' => 'sandi-salah-999'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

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
    Livewire::test(Login::class)
        ->fillForm(['email' => 'tidak.ada@example.test', 'password' => 'apa-saja'])
        ->call('authenticate');

    $event = AppEvent::query()->where('event_type', 'auth.login.failed')->sole();

    expect($event->actor_id)->toBeNull()
        ->and($event->metadata['reason'] ?? null)->toBe('unknown_user');
});
