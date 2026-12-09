<?php

namespace App\Modules\Hub\Infrastructure;

/**
 * Pembaca DNS, dipisah agar tes bisa memakai versi palsu.
 */
interface HostResolver
{
    /**
     * @return list<string> alamat IPv4 untuk nama host; kosong bila gagal
     */
    public function resolve(string $host): array;
}
