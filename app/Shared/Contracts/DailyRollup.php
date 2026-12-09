<?php

namespace App\Shared\Contracts;

use Carbon\CarbonImmutable;

/**
 * Rekap harian satu jenis log mentah ke tabel statistik permanen. Harus
 * idempoten: merekap ulang hari yang sama menghasilkan isi yang sama.
 */
interface DailyRollup
{
    /** Nama unik rekap, dipakai di buku catatan daily_rollups. */
    public function name(): string;

    /**
     * Menulis ulang rekap untuk satu hari (WITA, 00.00 sampai sebelum 00.00 esok).
     *
     * @return int Jumlah baris rekap yang ditulis.
     */
    public function rollup(CarbonImmutable $date): int;
}
