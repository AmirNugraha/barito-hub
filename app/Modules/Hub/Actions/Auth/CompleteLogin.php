<?php

namespace App\Modules\Hub\Actions\Auth;

use App\Modules\Hub\Auth\LoginAudit;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginStep;
use App\Modules\Hub\Auth\PendingTwoFactorLogin;
use App\Shared\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Session\Session;

/**
 * Menyelesaikan login setelah identitas diterima. Pengguna yang sudah
 * mengaktifkan TOTP belum dilogin-kan sampai kodenya benar (AC07).
 */
final class CompleteLogin
{
    public function __construct(
        private readonly AuthFactory $auth,
        private readonly Session $session,
        private readonly PendingTwoFactorLogin $pending,
        private readonly LoginAudit $audit,
    ) {}

    public function __invoke(User $user, LoginMethod $method, bool $twoFactorPassed = false): LoginStep
    {
        if (! $twoFactorPassed && $user->hasAppAuthentication()) {
            $this->pending->start($user, $method);

            return LoginStep::TwoFactorRequired;
        }

        $this->pending->clear();
        $guard = $this->auth->guard('web');

        if (! $guard instanceof StatefulGuard) {
            throw new \LogicException('Guard web harus berbasis sesi.');
        }

        $guard->login($user);
        $this->session->regenerate();
        $this->audit->succeeded($user, $method);

        return LoginStep::Authenticated;
    }
}
