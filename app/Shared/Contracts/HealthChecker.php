<?php

namespace App\Shared\Contracts;

use App\Shared\Data\HealthCheckResult;

/**
 * Pemeriksa ketersediaan sebuah URL aplikasi (F12). Tidak boleh mengirim
 * data pengguna (cookie, token) ke aplikasi yang diperiksa.
 */
interface HealthChecker
{
    public function check(string $url): HealthCheckResult;
}
