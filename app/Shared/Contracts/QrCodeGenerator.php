<?php

namespace App\Shared\Contracts;

/**
 * Pembuat QR code. Mengembalikan isi berkas (bukan base64).
 */
interface QrCodeGenerator
{
    public function png(string $data): string;

    public function svg(string $data): string;
}
