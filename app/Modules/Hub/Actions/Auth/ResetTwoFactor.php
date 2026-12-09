<?php

namespace App\Modules\Hub\Actions\Auth;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Administrator menghapus TOTP pegawai yang kehilangan perangkatnya. Saat masuk
 * panel berikutnya, pegawai wajib mengaktifkan TOTP lagi.
 */
final class ResetTwoFactor
{
    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(User $actor, User $user): void
    {
        Gate::forUser($actor)->authorize('update', $user);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        $this->events->record('user.mfa_reset', 'hub', EventOutcome::Success, $user, $actor);
    }
}
