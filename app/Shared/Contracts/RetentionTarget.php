<?php

namespace App\Shared\Contracts;

/**
 * Satu tabel log mentah yang dibersihkan setelah masa simpan. Modul
 * mendaftarkannya dengan tag "retention.targets".
 */
interface RetentionTarget
{
    public function table(): string;

    /** Kolom waktu yang menentukan umur baris. */
    public function timestampColumn(): string;

    public function retentionMonths(): int;

    /** Rekap yang wajib selesai sebelum baris dihapus; null bila tidak direkap. */
    public function rollup(): ?DailyRollup;
}
