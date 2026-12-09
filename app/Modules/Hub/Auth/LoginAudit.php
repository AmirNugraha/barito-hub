<?php

namespace App\Modules\Hub\Auth;

use App\Modules\Hub\Models\LoginLog;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use App\Shared\Support\IdentifierHasher;
use Illuminate\Http\Request;

/**
 * Mencatat login ke login_logs. Penolakan juga dicatat ke app_events
 * (auth.login.failed). Login sukses ke app_events dicatat listener event
 * Login milik Shared (auth.login.success).
 */
final class LoginAudit
{
    public function __construct(
        private readonly Request $request,
        private readonly IdentifierHasher $hasher,
        private readonly EventRecorder $events,
    ) {}

    public function succeeded(User $user, LoginMethod $method): void
    {
        $this->log($user->id, $user->email, true, null, $method);
    }

    public function failed(LoginFailure $failure, LoginMethod $method, ?string $email = null, ?User $user = null): void
    {
        $this->log($user?->id, $email ?? $user?->email, false, $failure, $method);

        $this->events->record('auth.login.failed', 'hub', EventOutcome::Failed, $user, $user, [
            'method' => $method->value,
            'reason' => $failure->value,
            'email_hash' => $this->hasher->hash($email ?? $user?->email),
        ]);
    }

    private function log(?int $userId, ?string $email, bool $success, ?LoginFailure $failure, LoginMethod $method): void
    {
        LoginLog::query()->create([
            'user_id' => $userId,
            'email_masked' => MaskedEmail::mask($email),
            'email_hash' => $this->hasher->hash($email),
            'success' => $success,
            'reason' => $failure?->value,
            'method' => $method->value,
            'ip_hash' => $this->hasher->hash($this->request->ip()),
            'created_at' => now(),
        ]);
    }
}
