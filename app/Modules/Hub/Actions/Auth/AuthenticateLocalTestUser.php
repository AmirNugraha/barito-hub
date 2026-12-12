<?php

namespace App\Modules\Hub\Actions\Auth;

use App\Modules\Hub\Auth\LocalLogin;
use App\Modules\Hub\Auth\LoginAudit;
use App\Modules\Hub\Auth\LoginFailure;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginOutcome;
use App\Shared\Models\User;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Memilih akun uji di /masuk/uji (ADR 0012). Hanya akun berdomain uji yang
 * aktif yang diterima; TOTP tetap diminta pada langkah berikutnya untuk
 * peran yang mewajibkannya. Setiap percobaan dicatat di login_logs.
 */
final class AuthenticateLocalTestUser
{
    public function __construct(
        private readonly LocalLogin $local,
        private readonly LoginAudit $audit,
    ) {}

    public function __invoke(string $publicId): LoginOutcome
    {
        if (! $this->local->available()) {
            throw new NotFoundHttpException;
        }

        $user = User::query()->wherePublicId($publicId)->first();

        if ($user === null || ! LocalLogin::isDemo($user)) {
            $this->audit->failed(LoginFailure::NotRegistered, LoginMethod::LocalTest);

            return LoginOutcome::rejected(LoginFailure::NotRegistered);
        }

        if (! $user->is_active) {
            $this->audit->failed(LoginFailure::Inactive, LoginMethod::LocalTest, null, $user);

            return LoginOutcome::rejected(LoginFailure::Inactive);
        }

        return LoginOutcome::accepted($user);
    }
}
