<?php

namespace App\Shared\Data;

/**
 * Hasil satu cek status. statusCode null berarti tidak ada respons (waktu
 * habis, DNS, atau koneksi ditolak).
 */
final readonly class HealthCheckResult
{
    public function __construct(
        public ?int $statusCode,
        public int $responseMs,
        public bool $isUp,
    ) {}
}
