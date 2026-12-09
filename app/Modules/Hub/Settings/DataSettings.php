<?php

namespace App\Modules\Hub\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Masa simpan log mentah (bulan). Rekap harian disimpan permanen.
 */
class DataSettings extends Settings
{
    public int $click_log_retention_months;

    public int $login_log_retention_months;

    public int $event_retention_months;

    public static function group(): string
    {
        return 'data';
    }
}
