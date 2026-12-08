<?php

namespace App\Modules\Hub\Catalog;

/**
 * Aplikasi seperti yang ditampilkan di katalog publik. Sengaja tidak memuat
 * URL tujuan: tombol Buka selalu mengarah ke /go/{slug} (AC01).
 */
final readonly class CatalogApplication
{
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $description,
        public ?string $ownerUnit,
        public bool $requiresLogin,
        public bool $officeOnly,
    ) {}

    public function goUrl(): string
    {
        return route('go', ['slug' => $this->slug]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            slug: (string) $data['slug'],
            name: (string) $data['name'],
            description: $data['description'] ?? null,
            ownerUnit: $data['ownerUnit'] ?? null,
            requiresLogin: (bool) $data['requiresLogin'],
            officeOnly: (bool) $data['officeOnly'],
        );
    }
}
