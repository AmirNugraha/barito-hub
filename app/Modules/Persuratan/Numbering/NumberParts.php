<?php

namespace App\Modules\Persuratan\Numbering;

use Carbon\CarbonImmutable;

/**
 * Nilai untuk mengisi placeholder pola nomor.
 */
final readonly class NumberParts
{
    public function __construct(
        public int $sequence,
        public string $documentTypeCode,
        public string $classificationCode,
        public string $unitCode,
        public CarbonImmutable $letterDate,
    ) {}
}
