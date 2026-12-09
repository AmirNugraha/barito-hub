<?php

namespace App\Modules\Hub\Http\Controllers\Auth;

use App\Modules\Hub\Actions\Auth\AuthenticateEmergencyAdmin;
use App\Modules\Hub\Actions\Auth\CompleteLogin;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginStep;
use App\Modules\Hub\Http\Requests\EmergencyLoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * /masuk/darurat: login kata sandi khusus akun administrator darurat, dipakai
 * bila Google tidak bisa diakses. Tidak ditautkan dari halaman mana pun.
 */
final class EmergencyLoginController
{
    public function show(): View
    {
        return view('hub::auth.emergency');
    }

    public function store(EmergencyLoginRequest $request, AuthenticateEmergencyAdmin $authenticate, CompleteLogin $complete): RedirectResponse
    {
        $outcome = $authenticate($request->string('email')->toString(), $request->string('password')->toString());

        if ($outcome->user === null) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('login.emergency.failed')]);
        }

        return $complete($outcome->user, LoginMethod::Emergency) === LoginStep::TwoFactorRequired
            ? redirect()->route('login.two-factor')
            : redirect()->intended(route('filament.admin.pages.dashboard'));
    }
}
