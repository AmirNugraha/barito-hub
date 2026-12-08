<?php

namespace App\Modules\Hub\Data;

use App\Modules\Hub\Enums\AnnouncementLevel;
use Illuminate\Support\Carbon;

final readonly class AnnouncementData
{
    public function __construct(
        public string $title,
        public ?int $serviceId = null,
        public ?string $body = null,
        public AnnouncementLevel $level = AnnouncementLevel::Info,
        public ?Carbon $startsAt = null,
        public ?Carbon $endsAt = null,
        public bool $isActive = true,
    ) {}

    /**
     * @param  array<string, mixed>  $data  state form Filament
     */
    public static function fromArray(array $data): self
    {
        $level = $data['level'] ?? AnnouncementLevel::Info;

        return new self(
            title: trim((string) $data['title']),
            serviceId: filled($data['service_id'] ?? null) ? (int) $data['service_id'] : null,
            body: filled($data['body'] ?? null) ? trim((string) $data['body']) : null,
            level: $level instanceof AnnouncementLevel ? $level : AnnouncementLevel::from((string) $level),
            startsAt: filled($data['starts_at'] ?? null) ? Carbon::parse($data['starts_at']) : null,
            endsAt: filled($data['ends_at'] ?? null) ? Carbon::parse($data['ends_at']) : null,
            isActive: (bool) ($data['is_active'] ?? true),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'service_id' => $this->serviceId,
            'title' => $this->title,
            'body' => $this->body,
            'level' => $this->level,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'is_active' => $this->isActive,
        ];
    }
}
