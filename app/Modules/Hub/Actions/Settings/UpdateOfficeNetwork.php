<?php

namespace App\Modules\Hub\Actions\Settings;

use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Menyimpan nama host DDNS dan daftar CIDR manual. Perubahan langsung berlaku
 * untuk pemeriksaan /go berikutnya (AC05).
 */
final class UpdateOfficeNetwork
{
    public function __construct(
        private readonly OfficeNetworkSettings $settings,
        private readonly SettingsChange $change,
    ) {}

    /**
     * @param  list<array{cidr?: mixed, label?: mixed}>  $networks
     * @return list<string>
     */
    public function __invoke(User $actor, ?string $ddnsHost, array $networks): array
    {
        $clean = [];

        foreach ($networks as $index => $row) {
            $cidr = trim((string) ($row['cidr'] ?? ''));

            if ($cidr === '') {
                continue;
            }

            if (! self::isValidNetwork($cidr)) {
                throw ValidationException::withMessages([
                    "manual_networks.{$index}.cidr" => __('settings.office_network.invalid_cidr', ['value' => $cidr]),
                ]);
            }

            $label = trim((string) ($row['label'] ?? ''));
            $clean[] = ['cidr' => $cidr, 'label' => $label === '' ? null : $label];
        }

        $host = $ddnsHost !== null && trim($ddnsHost) !== '' ? mb_strtolower(trim($ddnsHost)) : null;

        if ($host !== null && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            throw ValidationException::withMessages(['ddns_host' => __('settings.office_network.invalid_host')]);
        }

        $values = ['ddns_host' => $host, 'manual_networks' => $clean];

        if ($host !== $this->settings->ddns_host) {
            // Host berganti: IP lama tidak berlaku sampai pembacaan berikutnya.
            $values['ddns_ip'] = null;
            $values['ddns_resolved_at'] = null;
        }

        return $this->change->apply($actor, $this->settings, $values);
    }

    public static function isValidNetwork(string $value): bool
    {
        [$address, $prefix] = array_pad(explode('/', $value, 2), 2, null);

        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if ($prefix === null) {
            return true;
        }

        $max = str_contains((string) $address, ':') ? 128 : 32;

        return ctype_digit($prefix) && (int) $prefix <= $max && IpUtils::checkIp((string) $address, $value);
    }
}
