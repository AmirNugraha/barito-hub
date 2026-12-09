<?php

namespace App\Modules\Hub\Actions\Auth;

use App\Modules\Hub\Auth\LoginAudit;
use App\Modules\Hub\Auth\LoginFailure;
use App\Modules\Hub\Auth\LoginOutcome;
use App\Modules\Hub\Auth\PendingTwoFactorLogin;
use App\Shared\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;

/**
 * Memeriksa kode TOTP (6 digit) atau kode pemulihan untuk login yang tertunda.
 * Kode yang sudah dipakai tidak bisa dipakai ulang.
 */
final class VerifyTwoFactorLogin
{
    public function __construct(
        private readonly PendingTwoFactorLogin $pending,
        private readonly LoginAudit $audit,
    ) {}

    public function __invoke(string $code): LoginOutcome
    {
        $user = $this->pending->user();
        $method = $this->pending->method();

        if ($user === null) {
            $this->pending->clear();
            $this->audit->failed(LoginFailure::TwoFactorExpired, $method);

            return LoginOutcome::rejected(LoginFailure::TwoFactorExpired);
        }

        if (! $this->verify($user, trim($code))) {
            $this->audit->failed(LoginFailure::TwoFactorInvalid, $method, null, $user);

            return LoginOutcome::rejected(LoginFailure::TwoFactorInvalid);
        }

        return LoginOutcome::accepted($user);
    }

    private function verify(User $user, string $code): bool
    {
        $secret = $user->getAppAuthenticationSecret();

        if ($secret === null || $code === '') {
            return false;
        }

        $provider = AppAuthentication::make();

        if (preg_match('/^\d{6}$/', $code) === 1) {
            return $provider->verifyCode($code, $secret, shouldPreventCodeReuse: true);
        }

        return $provider->verifyRecoveryCode($code, $user);
    }
}
