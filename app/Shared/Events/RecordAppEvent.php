<?php

namespace App\Shared\Events;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use App\Shared\Support\IdentifierHasher;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Listener terpusat: menerjemahkan event framework dan domain menjadi catatan
 * di app_events lewat EventRecorder.
 */
final class RecordAppEvent
{
    /**
     * Event yang ditangani listener ini.
     *
     * @var list<class-string>
     */
    public const EVENTS = [
        Login::class,
        Logout::class,
        Failed::class,
        UnitChanged::class,
        TwoFactorChanged::class,
    ];

    public function __construct(
        private readonly EventRecorder $recorder,
        private readonly IdentifierHasher $hasher,
    ) {}

    public function handle(object $event): void
    {
        match (true) {
            $event instanceof Login => $this->onLogin($event),
            $event instanceof Logout => $this->onLogout($event),
            $event instanceof Failed => $this->onFailed($event),
            $event instanceof TwoFactorChanged => $this->onTwoFactorChanged($event),
            $event instanceof UnitChanged => $this->onUnitChanged($event),
            default => null,
        };
    }

    private function onLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        }

        $this->recorder->record(
            type: 'auth.login.success',
            module: 'shared',
            outcome: EventOutcome::Success,
            actor: $event->user,
            metadata: ['guard' => $event->guard, 'remember' => $event->remember],
        );
    }

    private function onLogout(Logout $event): void
    {
        if ($event->user === null) {
            return;
        }

        $this->recorder->record(
            type: 'auth.logout',
            module: 'shared',
            outcome: EventOutcome::Success,
            actor: $event->user,
            metadata: ['guard' => $event->guard],
        );
    }

    private function onTwoFactorChanged(TwoFactorChanged $event): void
    {
        $this->recorder->record(
            type: 'auth.mfa.'.$event->action,
            module: 'shared',
            outcome: EventOutcome::Success,
            subject: $event->user,
            actor: $event->user,
        );
    }

    private function onFailed(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        $this->recorder->record(
            type: 'auth.login.failed',
            module: 'shared',
            outcome: EventOutcome::Failed,
            actor: $event->user,
            metadata: [
                'guard' => $event->guard,
                'email_hash' => $this->hasher->hash(is_string($email) ? $email : null),
                'reason' => $event->user === null ? 'unknown_user' : 'invalid_credentials',
            ],
        );
    }

    private function onUnitChanged(UnitChanged $event): void
    {
        $this->recorder->record(
            type: 'unit.'.$event->action,
            module: 'hub',
            outcome: EventOutcome::Success,
            subject: $event->unit,
            metadata: array_filter([
                'code' => $event->unit->code,
                'changed_fields' => $event->changedFields,
            ]),
        );
    }
}
