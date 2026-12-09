<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Nilai awal menu Pengaturan modul Hub. Semua nilai bisa diubah administrator
 * tanpa deploy (AC05).
 */
return new class extends SettingsMigration
{
    /**
     * @var array<string, mixed>
     */
    private const DEFAULTS = [
        'office_network.ddns_host' => null,
        'office_network.ddns_ip' => null,
        'office_network.ddns_resolved_at' => null,
        'office_network.manual_networks' => [],
        'office_network.temporary_ips' => [],
        'access_defaults.requires_login' => true,
        'access_defaults.network_scope' => 'anywhere',
        'login.google_enabled' => true,
        'login.session_lifetime' => 120,
        'data.click_log_retention_months' => 12,
        'data.login_log_retention_months' => 12,
        'identity.institution_name' => 'BPDAS Barito',
        'identity.footer_text' => null,
        'identity.privacy_url' => null,
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $property => $value) {
            $this->migrator->add($property, $value);
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::DEFAULTS) as $property) {
            $this->migrator->deleteIfExists($property);
        }
    }
};
