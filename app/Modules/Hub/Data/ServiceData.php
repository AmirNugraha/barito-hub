<?php

namespace App\Modules\Hub\Data;

/**
 * Isi layanan yang boleh diubah operator (tanpa aturan akses dan operator).
 */
final readonly class ServiceData
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $icon = null,
        public ?string $shortDescription = null,
        public ?string $description = null,
        public ?string $contactName = null,
        public ?string $contactPhone = null,
        public ?string $serviceHours = null,
        public ?string $guideUrl = null,
        public ?int $ownerUnitId = null,
        public bool $isFeatured = false,
        public bool $isActive = true,
        public array $tags = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data  state form Filament
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: trim((string) $data['name']),
            slug: self::nullableString($data['slug'] ?? null),
            icon: self::nullableString($data['icon'] ?? null),
            shortDescription: self::nullableString($data['short_description'] ?? null),
            description: self::nullableString($data['description'] ?? null),
            contactName: self::nullableString($data['contact_name'] ?? null),
            contactPhone: self::nullableString($data['contact_phone'] ?? null),
            serviceHours: self::nullableString($data['service_hours'] ?? null),
            guideUrl: self::nullableString($data['guide_url'] ?? null),
            ownerUnitId: isset($data['owner_unit_id']) && $data['owner_unit_id'] !== '' ? (int) $data['owner_unit_id'] : null,
            isFeatured: (bool) ($data['is_featured'] ?? false),
            isActive: (bool) ($data['is_active'] ?? true),
            tags: array_values(array_unique(array_filter(array_map(
                fn (mixed $tag): string => trim((string) $tag),
                (array) ($data['tags'] ?? []),
            )))),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'icon' => $this->icon,
            'short_description' => $this->shortDescription,
            'description' => $this->description,
            'contact_name' => $this->contactName,
            'contact_phone' => $this->contactPhone,
            'service_hours' => $this->serviceHours,
            'guide_url' => $this->guideUrl,
            'owner_unit_id' => $this->ownerUnitId,
            'is_featured' => $this->isFeatured,
            'is_active' => $this->isActive,
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
