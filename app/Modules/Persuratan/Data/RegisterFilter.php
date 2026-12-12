<?php

namespace App\Modules\Persuratan\Data;

use App\Modules\Persuratan\Enums\LetterChannel;
use App\Modules\Persuratan\Enums\LetterStatus;

/**
 * Saringan register nomor surat: jenis naskah, jalur, seksi, tahun, status.
 * Nilai yang tidak sah diabaikan (saringan datang dari URL tabel).
 */
final readonly class RegisterFilter
{
    public function __construct(
        public ?int $documentTypeId = null,
        public ?LetterChannel $channel = null,
        public ?int $unitId = null,
        public ?int $year = null,
        public ?LetterStatus $status = null,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public static function fromArray(array $input): self
    {
        $int = fn (string $key): ?int => is_numeric($input[$key] ?? null) ? (int) $input[$key] : null;

        return new self(
            documentTypeId: $int('document_type_id'),
            channel: is_string($input['channel'] ?? null) ? LetterChannel::tryFrom($input['channel']) : null,
            unitId: $int('unit_id'),
            year: $int('year'),
            status: is_string($input['status'] ?? null) ? LetterStatus::tryFrom($input['status']) : null,
        );
    }

    /**
     * @return array<string, int|string>
     */
    public function toMetadata(): array
    {
        return array_filter([
            'document_type_id' => $this->documentTypeId,
            'channel' => $this->channel?->value,
            'unit_id' => $this->unitId,
            'year' => $this->year,
            'status' => $this->status?->value,
        ], fn (mixed $value): bool => $value !== null);
    }
}
