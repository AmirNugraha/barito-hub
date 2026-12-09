<?php

namespace App\Modules\Hub\Actions\Settings;

use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Models\User;

final class RemoveTemporaryOfficeIp
{
    public function __construct(
        private readonly OfficeNetworkSettings $settings,
        private readonly SettingsChange $change,
    ) {}

    public function __invoke(User $actor, string $ip): void
    {
        $entries = array_values(array_filter(
            $this->settings->temporary_ips,
            fn (array $entry): bool => $entry['ip'] !== $ip,
        ));

        $this->change->apply($actor, $this->settings, ['temporary_ips' => $entries], 'office_ip.temporary_removed');
    }
}
