<?php

namespace App\Modules\Hub\Data;

/**
 * Isi aplikasi. $access dan $inheritAccess bernilai null bila form tidak
 * memuat aturan akses (misalnya diisi operator), sehingga nilainya tidak diubah.
 */
final readonly class ApplicationData
{
    public function __construct(
        public string $name,
        public string $url,
        public ?string $slug = null,
        public ?string $description = null,
        public ?string $ownerUnit = null,
        public bool $isActive = true,
        public ?bool $inheritAccess = null,
        public ?AccessRules $access = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data  state form Filament
     */
    public static function fromArray(array $data): self
    {
        $hasAccess = array_key_exists('inherit_access', $data);

        return new self(
            name: trim((string) $data['name']),
            url: trim((string) $data['url']),
            slug: filled($data['slug'] ?? null) ? trim((string) $data['slug']) : null,
            description: filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            ownerUnit: filled($data['owner_unit'] ?? null) ? trim((string) $data['owner_unit']) : null,
            isActive: (bool) ($data['is_active'] ?? true),
            inheritAccess: $hasAccess ? (bool) $data['inherit_access'] : null,
            access: $hasAccess && ! $data['inherit_access'] ? AccessRules::fromArray($data) : null,
        );
    }

    public function changesAccess(): bool
    {
        return $this->inheritAccess !== null;
    }
}
