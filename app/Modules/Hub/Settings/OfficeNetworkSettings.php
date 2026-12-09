<?php

namespace App\Modules\Hub\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Jaringan kantor: nama host DDNS router, IP hasil DDNS terakhir, daftar CIDR
 * manual, dan IP sementara dengan masa berlaku.
 */
class OfficeNetworkSettings extends Settings
{
    // Tipe array memakai @phpstan-var, bukan @var: spatie/laravel-settings membaca
    // @var untuk cast dan tidak mengenal array shape.
    public ?string $ddns_host;

    public ?string $ddns_ip;

    /** Waktu ISO-8601 pembacaan DDNS terakhir yang berhasil. */
    public ?string $ddns_resolved_at;

    /**
     * @phpstan-var list<array{cidr: string, label: string|null}>
     */
    public array $manual_networks;

    /**
     * @phpstan-var list<array{ip: string, label: string|null, expires_at: string, added_by: int|null}>
     */
    public array $temporary_ips;

    public static function group(): string
    {
        return 'office_network';
    }
}
