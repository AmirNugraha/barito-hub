<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Pengaturan S3: masa simpan app_events, kontak staf IT, tanggal kebijakan
 * privasi, dan logo instansi.
 */
return new class extends SettingsMigration
{
    /**
     * @var array<string, mixed>
     */
    private const DEFAULTS = [
        'data.event_retention_months' => 12,
        'identity.support_contact' => null,
        'identity.privacy_updated_at' => '2026-12-11',
        'identity.logo_file_id' => null,
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $property => $value) {
            if (! $this->migrator->exists($property)) {
                $this->migrator->add($property, $value);
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::DEFAULTS) as $property) {
            $this->migrator->deleteIfExists($property);
        }
    }
};
