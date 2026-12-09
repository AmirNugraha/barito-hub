<?php

namespace App\Modules\Hub\Http\Controllers\Auth;

use App\Modules\Hub\Actions\Auth\CompleteLogin;
use App\Modules\Hub\Actions\Auth\VerifyTwoFactorLogin;
use App\Modules\Hub\Auth\LoginFailure;
use App\Modules\Hub\Auth\PendingTwoFactorLogin;
use App\Modules\Hub\Http\DeniedNotice;
use App\Modules\Hub\Http\Requests\TwoFactorChallengeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * /masuk/verifikasi: kode TOTP atau kode pemulihan setelah identitas diterima.
 */
final class TwoFactorChallengeController
{
    public function show(PendingTwoFactorLogin $pending): View|RedirectResponse
    {
        if (! $pending->exists()) {
            return redirect()->route('login');
        }

        return view('hub::auth.two-factor');
    }

    public function store(
        TwoFactorChallengeRequest $request,
        VerifyTwoFactorLogin $verify,
        CompleteLogin $complete,
        PendingTwoFactorLogin $pending,
    ): RedirectResponse {
        $method = $pending->method();
        $outcome = $verify($request->string('code')->toString());

        if ($outcome->user === null) {
            if ($outcome->failure === LoginFailure::TwoFactorExpired) {
                return DeniedNotice::redirect('login.'.LoginFailure::TwoFactorExpired->value);
            }

            return back()->withErrors(['code' => __('login.two_factor.invalid')]);
        }

        $complete($outcome->user, $method, twoFactorPassed: true);

        return redirect()->intended(route('home'));
    }
}
