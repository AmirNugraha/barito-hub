<?php

namespace App\Modules\Hub\Actions\Auth;

use App\Modules\Hub\Auth\LoginAudit;
use App\Modules\Hub\Auth\LoginFailure;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginOutcome;
use App\Modules\Hub\Settings\LoginSettings;
use App\Shared\Models\User;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * Memeriksa akun Google (AC02). Hanya email terverifikasi Google yang terdaftar
 * dan aktif yang diterima. Setelah login pertama google_id disimpan, lalu login
 * berikutnya dicocokkan lewat ID itu walau email Google berganti.
 */
final class AuthenticateWithGoogle
{
    public function __construct(
        private readonly LoginSettings $settings,
        private readonly LoginAudit $audit,
    ) {}

    public function __invoke(SocialiteUser $google): LoginOutcome
    {
        $email = mb_strtolower(trim((string) $google->getEmail()));
        $googleId = (string) $google->getId();

        if (! $this->settings->google_enabled) {
            return $this->reject(LoginFailure::GoogleDisabled, $email);
        }

        if ($googleId === '' || ! $this->emailVerified($google)) {
            return $this->reject(LoginFailure::EmailUnverified, $email);
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', $email)->first();

        if ($user === null) {
            return $this->reject(LoginFailure::NotRegistered, $email);
        }

        if ($user->google_id !== null && ! hash_equals($user->google_id, $googleId)) {
            return $this->reject(LoginFailure::GoogleIdMismatch, $email, $user);
        }

        if (! $user->is_active) {
            return $this->reject(LoginFailure::Inactive, $email, $user);
        }

        if ($user->google_id === null) {
            $user->forceFill(['google_id' => $googleId])->save();
        }

        return LoginOutcome::accepted($user);
    }

    private function emailVerified(SocialiteUser $google): bool
    {
        $raw = method_exists($google, 'getRaw') ? (array) $google->getRaw() : [];
        $verified = $raw['email_verified'] ?? $raw['verified_email'] ?? false;

        return $verified === true || $verified === 'true' || $verified === 1;
    }

    private function reject(LoginFailure $failure, string $email, ?User $user = null): LoginOutcome
    {
        $this->audit->failed($failure, LoginMethod::Google, $email !== '' ? $email : null, $user);

        return LoginOutcome::rejected($failure);
    }
}
