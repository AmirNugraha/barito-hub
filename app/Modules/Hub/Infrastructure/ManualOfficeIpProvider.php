<?php

namespace App\Modules\Hub\Infrastructure;

use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Contracts\OfficeIpProvider;
use Illuminate\Support\Carbon;

/**
 * IP kantor dari menu Pengaturan: daftar CIDR manual ditambah IP sementara
 * yang belum kedaluwarsa (AC05).
 */
final class ManualOfficeIpProvider implements OfficeIpProvider
{
    public function __construct(private readonly OfficeNetworkSettings $settings) {}

    public function networks(): array
    {
        $networks = array_map(fn (array $row): string => $row['cidr'], $this->settings->manual_networks);

        foreach ($this->settings->temporary_ips as $temporary) {
            if (Carbon::parse($temporary['expires_at'])->isFuture()) {
                $networks[] = $temporary['ip'];
            }
        }

        return array_values(array_filter($networks, fn (string $network): bool => $network !== ''));
    }
}
