<?php

namespace App\Modules\Hub\Catalog;

final readonly class CatalogAnnouncement
{
    public function __construct(
        public string $title,
        public ?string $body,
        public string $level,
        public ?string $endsAt,
    ) {}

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
            title: (string) $data['title'],
            body: $data['body'] ?? null,
            level: (string) $data['level'],
            endsAt: $data['endsAt'] ?? null,
        );
    }
}
