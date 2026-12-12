<?php

namespace App\Modules\Hub\Support;

use App\Modules\Hub\Settings\IdentitySettings;
use App\Shared\Support\SignedLink;

/**
 * Identitas instansi dari Pengaturan > Identitas, siap dipakai view publik.
 */
final readonly class InstitutionIdentity
{
    public function __construct(
        public string $name,
        public ?string $footer,
        public string $privacyUrl,
        public ?string $logoUrl,
        public ?string $supportContact,
        public ?string $privacyUpdatedAt,
    ) {}

    public static function fromSettings(IdentitySettings $settings): self
    {
        return new self(
            name: $settings->institution_name,
            footer: $settings->footer_text,
            privacyUrl: $settings->privacy_url ?? route('about').'#privasi',
            logoUrl: $settings->logo_file_id !== null ? SignedLink::route('files.show', ['file' => $settings->logo_file_id]) : null,
            supportContact: $settings->support_contact,
            privacyUpdatedAt: $settings->privacy_updated_at,
        );
    }
}
