<?php

namespace App\Modules\Hub\Http\Controllers\Auth;

use App\Modules\Hub\Settings\LoginSettings;
use Illuminate\Contracts\View\View;

/**
 * /masuk: tombol "Masuk dengan Google".
 */
final class LoginPageController
{
    public function __invoke(LoginSettings $settings): View
    {
        return view('hub::auth.login', ['googleEnabled' => $settings->google_enabled]);
    }
}
