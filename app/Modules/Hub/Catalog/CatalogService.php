<?php

namespace App\Modules\Hub\Catalog;

/**
 * Layanan seperti yang ditampilkan di katalog publik (tanpa URL aplikasi).
 */
final readonly class CatalogService
{
    /**
     * @param  list<string>  $tags
     * @param  list<CatalogApplication>  $applications
     * @param  list<CatalogAnnouncement>  $announcements
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $icon,
        public ?string $shortDescription,
        public ?string $description,
        public ?string $contactName,
        public ?string $contactPhone,
        public ?string $serviceHours,
        public ?string $guideUrl,
        public ?string $ownerUnitName,
        public bool $requiresLogin,
        public bool $officeOnly,
        public array $tags,
        public array $applications,
        public array $announcements,
    ) {}

    public function url(): string
    {
        return route('services.show', ['slug' => $this->slug]);
    }

    /**
     * Kartu dengan tepat satu aplikasi langsung membuka aplikasi itu (F04).
     */
    public function directApplication(): ?CatalogApplication
    {
        return count($this->applications) === 1 ? $this->applications[0] : null;
    }

    public function matches(string $term): bool
    {
        $haystack = mb_strtolower(implode(' ', [
            $this->name,
            $this->shortDescription,
            $this->description,
            implode(' ', $this->tags),
            implode(' ', array_map(fn (CatalogApplication $app): string => $app->name.' '.$app->description, $this->applications)),
        ]));

        foreach (preg_split('/\s+/', mb_strtolower(trim($term))) ?: [] as $word) {
            if ($word !== '' && ! str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...get_object_vars($this),
            'applications' => array_map(fn (CatalogApplication $app): array => $app->toArray(), $this->applications),
            'announcements' => array_map(fn (CatalogAnnouncement $a): array => $a->toArray(), $this->announcements),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            slug: (string) $data['slug'],
            name: (string) $data['name'],
            icon: (string) $data['icon'],
            shortDescription: $data['shortDescription'] ?? null,
            description: $data['description'] ?? null,
            contactName: $data['contactName'] ?? null,
            contactPhone: $data['contactPhone'] ?? null,
            serviceHours: $data['serviceHours'] ?? null,
            guideUrl: $data['guideUrl'] ?? null,
            ownerUnitName: $data['ownerUnitName'] ?? null,
            requiresLogin: (bool) $data['requiresLogin'],
            officeOnly: (bool) $data['officeOnly'],
            tags: array_values($data['tags'] ?? []),
            applications: array_values(array_map(CatalogApplication::fromArray(...), $data['applications'] ?? [])),
            announcements: array_values(array_map(CatalogAnnouncement::fromArray(...), $data['announcements'] ?? [])),
        );
    }
}
