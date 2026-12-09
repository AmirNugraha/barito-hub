<?php

namespace App\Modules\Hub\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Login pegawai. Kredensial Google tetap di .env, bukan di sini. TOTP untuk
 * administrator dan operator selalu wajib dan tidak menjadi pengaturan.
 */
class LoginSettings extends Settings
{
    public bool $google_enabled;

    /** Menit tanpa aktivitas sebelum sesi berakhir. */
    public int $session_lifetime;

    public static function group(): string
    {
        return 'login';
    }
}
