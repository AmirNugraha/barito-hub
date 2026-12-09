<?php

use App\Modules\Hub\Actions\Auth\ResetTwoFactor;
use App\Modules\Hub\Actions\Settings\AddTemporaryOfficeIp;
use App\Modules\Hub\Actions\Settings\UpdateGroupSettings;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;

/*
| AC14: setiap jenis kejadian baru S2 menghasilkan tepat satu baris app_events
| dengan aktor, subjek, hasil, dan waktu; metadata tanpa sandi, kode, atau token.
*/

beforeEach(function () {
    seedReferenceData();
});

function soleEvent(string $type): AppEvent
{
    return AppEvent::query()->where('event_type', $type)->sole();
}

it('mencatat kejadian akses dengan aktor, subjek, hasil, dan waktu', function () {
    $user = createUserWithRole('pegawai');
    $allowed = Application::factory()->for(Service::factory())->create();
    $denied = Application::factory()->for(Service::factory()->state(['allowed_roles' => ['pimpinan']]))->create();

    $this->actingAs($user)->get('/go/'.$allowed->slug);
    $this->actingAs($user)->get('/go/'.$denied->slug);

    foreach (['access.allowed' => [$allowed, EventOutcome::Success], 'access.denied' => [$denied, EventOutcome::Denied]] as $type => [$app, $outcome]) {
        $event = soleEvent($type);
        expect($event)
            ->module->toBe('hub')
            ->outcome->toBe($outcome)
            ->actor_id->toBe($user->id)
            ->subject_type->toBe($app->getMorphClass())
            ->subject_id->toBe((string) $app->id)
            ->ip_hash->toHaveLength(64)
            ->and($event->occurred_at)->not->toBeNull();
    }
});

it('mencatat perubahan pengaturan, TOTP, dan reset 2FA tanpa nilai rahasia', function () {
    $admin = createAdministrator();
    $target = User::factory()->administrator()->create();

    app(UpdateGroupSettings::class)($admin, 'login', ['google_enabled' => false, 'session_lifetime' => 60]);
    app(AddTemporaryOfficeIp::class)($admin, '203.0.113.7', 1);

    $secret = AppAuthentication::make()->generateSecret();
    $target->saveAppAuthenticationSecret($secret);
    app(ResetTwoFactor::class)($admin, $target);
    $target->refresh()->saveAppAuthenticationSecret(null);

    expect(soleEvent('settings.changed'))
        ->actor_id->toBe($admin->id)
        ->outcome->toBe(EventOutcome::Success)
        ->metadata->toMatchArray(['group' => 'login'])
        ->and(soleEvent('settings.changed')->metadata['changed_fields'])->toEqualCanonicalizing(['google_enabled', 'session_lifetime'])
        ->and(soleEvent('office_ip.temporary_added')->actor_id)->toBe($admin->id)
        ->and(soleEvent('auth.mfa.enabled')->subject_id)->toBe((string) $target->id)
        ->and(soleEvent('user.mfa_reset'))->actor_id->toBe($admin->id)->subject_id->toBe((string) $target->id)
        ->and(AppEvent::query()->where('event_type', 'auth.mfa.disabled')->count())->toBe(0);

    $all = json_encode(AppEvent::query()->pluck('metadata'));
    expect($all)->not->toContain($secret)->not->toContain('password')->not->toContain('token');
});
