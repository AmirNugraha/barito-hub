<?php

namespace App\Modules\Hub\Retention;

use App\Modules\Hub\Settings\DataSettings;
use App\Shared\Contracts\DailyRollup;
use App\Shared\Contracts\RetentionTarget;

/**
 * login_logs disimpan sesuai Pengaturan > Data. Jumlah login per hari sudah
 * terekap lewat kejadian auth.* di event_stats_daily, jadi tidak direkap terpisah.
 */
final class LoginLogRetention implements RetentionTarget
{
    public function __construct(private readonly DataSettings $settings) {}

    public function table(): string
    {
        return 'login_logs';
    }

    public function timestampColumn(): string
    {
        return 'created_at';
    }

    public function retentionMonths(): int
    {
        return $this->settings->login_log_retention_months;
    }

    public function rollup(): ?DailyRollup
    {
        return null;
    }
}
