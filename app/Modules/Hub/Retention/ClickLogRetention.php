<?php

namespace App\Modules\Hub\Retention;

use App\Modules\Hub\Settings\DataSettings;
use App\Shared\Contracts\DailyRollup;
use App\Shared\Contracts\RetentionTarget;

/**
 * click_logs disimpan sesuai Pengaturan > Data, setelah direkap ke click_stats_daily.
 */
final class ClickLogRetention implements RetentionTarget
{
    public function __construct(private readonly DataSettings $settings) {}

    public function table(): string
    {
        return 'click_logs';
    }

    public function timestampColumn(): string
    {
        return 'clicked_at';
    }

    public function retentionMonths(): int
    {
        return $this->settings->click_log_retention_months;
    }

    public function rollup(): DailyRollup
    {
        return new ClickDailyRollup;
    }
}
