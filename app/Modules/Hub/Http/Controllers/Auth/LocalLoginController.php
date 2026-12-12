<?php

namespace App\Modules\Hub\Http\Controllers\Auth;

use App\Modules\Hub\Actions\Auth\AuthenticateLocalTestUser;
use App\Modules\Hub\Actions\Auth\CompleteLogin;
use App\Modules\Hub\Auth\LocalLogin;
use App\Modules\Hub\Auth\LoginMethod;
use App\Modules\Hub\Auth\LoginStep;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * /masuk/uji: pilih akun uji per peran (khusus lokal, ADR 0012). Bila sedang
 * masuk dengan akun lain, sesi lama diakhiri dulu agar peran tidak tercampur.
 */
final class LocalLoginController
{
    public function show(LocalLogin $local): View
    {
        abort_unless($local->available(), 404);

        return view('hub::auth.local-login', [
            'accounts' => $local->accounts(),
            'local' => $local,
        ]);
    }

    public function store(Request $request, AuthenticateLocalTestUser $authenticate, CompleteLogin $complete): RedirectResponse
    {
        $outcome = $authenticate((string) $request->input('account', ''));

        if ($outcome->user === null) {
            return back()->withErrors(['account' => __('login.local.failed.'.$outcome->failure?->value)]);
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $complete($outcome->user, LoginMethod::LocalTest) === LoginStep::TwoFactorRequired
            ? redirect()->route('login.two-factor')
            : redirect()->route('home');
    }
}
