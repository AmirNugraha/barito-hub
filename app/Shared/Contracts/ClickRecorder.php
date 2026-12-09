<?php

namespace App\Shared\Contracts;

/**
 * Pencatat klik tombol Buka ke statistik layanan.
 */
interface ClickRecorder
{
    /**
     * @param  string  $source  nilai ClickSource
     * @param  string  $result  nilai AccessResult
     */
    public function record(int $serviceId, int $applicationId, ?int $userId, string $source, string $result): void;
}
