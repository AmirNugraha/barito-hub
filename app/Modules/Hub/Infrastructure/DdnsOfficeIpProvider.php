<?php

namespace App\Modules\Hub\Infrastructure;

use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Contracts\OfficeIpProvider;

/**
 * IP kantor hasil pembacaan DDNS router terakhir. Diperbarui tiap 5 menit oleh
 * perintah hub:refresh-office-ip (Action RefreshOfficeIp).
 */
final class DdnsOfficeIpProvider implements OfficeIpProvider
{
    public function __construct(private readonly OfficeNetworkSettings $settings) {}

    public function networks(): array
    {
        return filled($this->settings->ddns_host) && filled($this->settings->ddns_ip)
            ? [(string) $this->settings->ddns_ip]
            : [];
    }
}
