<?php

namespace App\Modules\Hub\Actions\Auth;

use App\Modules\Hub\Auth\LoginAudit;
use App\Modules\Hub\Auth\LoginFailure;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Login darurat dengan kata sandi, hanya untuk akun administrator darurat yang
 * aktif. Semua penolakan memakai pesan yang sama agar tidak membocorkan email
 * yang terdaftar. Kode TOTP diminta pada langkah berikutnya.
 */
final class AuthenticateEmergencyAdmin
{
    public function __construct(private readonly LoginAudit $audit) {}

    public function __invoke(string $email, string $password): LoginOutcome
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        $valid = $user !== null
            && $user->password !== null
            && Hash::check($password, $user->password);

        if (! $valid || ! $user->is_emergency_admin || ! $user->isAdministrator()) {
            $this->audit->failed(LoginFailure::InvalidCredentials, LoginMethod::Emergency, $email, $user);

            return LoginOutcome::rejected(LoginFailure::InvalidCredentials);
        }

        return LoginOutcome::accepted($user);
    }
}
