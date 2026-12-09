<?php

namespace App\Modules\Hub\Http\Controllers\Auth;

use App\Modules\Hub\Actions\Auth\AuthenticateWithGoogle;
use App\Modules\Hub\Actions\Auth\CompleteLogin;
use App\Modules\Hub\Auth\LoginAudit;
use App\Modules\Hub\Auth\LoginFailure;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginStep;
use App\Modules\Hub\Http\DeniedNotice;
use App\Modules\Hub\Settings\LoginSettings;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Login Google (OAuth 2.0) dengan cakupan openid, email, dan profile saja.
 */
final class GoogleLoginController
{
    private const SCOPES = ['openid', 'email', 'profile'];

    public function redirect(LoginSettings $settings): SymfonyRedirect
    {
        if (! $settings->google_enabled) {
            return DeniedNotice::redirect('login.'.LoginFailure::GoogleDisabled->value);
        }

        $driver = Socialite::driver('google');

        if ($driver instanceof AbstractProvider) {
            $driver->setScopes(self::SCOPES);
        }

        return $driver->redirect();
    }

    public function callback(AuthenticateWithGoogle $authenticate, CompleteLogin $complete, LoginAudit $audit): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable) {
            // Pengguna membatalkan, state tidak cocok, atau Google tidak terjangkau.
            $audit->failed(LoginFailure::GoogleFailed, LoginMethod::Google);

            return DeniedNotice::redirect('login.'.LoginFailure::GoogleFailed->value);
        }

        $outcome = $authenticate($google);

        if ($outcome->user === null) {
            return DeniedNotice::redirect('login.'.$outcome->failure?->value);
        }

        return $complete($outcome->user, LoginMethod::Google) === LoginStep::TwoFactorRequired
            ? redirect()->route('login.two-factor')
            : redirect()->intended(route('home'));
    }
}
