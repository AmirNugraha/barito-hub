<?php

namespace App\Modules\Hub\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Nilai awal aturan akses untuk layanan baru.
 */
class AccessDefaultSettings extends Settings
{
    public bool $requires_login;

    /** Nilai enum NetworkScope. */
    public string $network_scope;

    public static function group(): string
    {
        return 'access_defaults';
    }
}
