<?php

namespace App\Shared\Contracts;

use App\Shared\Data\ReportPeriod;
use App\Shared\Support\UnitScope;

/**
 * Sumber data dashboard pimpinan dan laporan bulanan per seksi. Setiap modul
 * menyediakan angka agregat miliknya lewat kontrak ini (tag
 * "reports.unit_sources"), sehingga Hub tidak perlu mengenal model modul lain.
 * Hasilnya hanya angka per unit: tanpa nama pegawai, perihal, atau isi lain.
 */
interface UnitReportSource
{
    /**
     * Kunci tetap sumber, misalnya "layanan", "surat", atau "bmn".
     */
    public function key(): string;

    /**
     * Judul tabel dan nama lembar XLSX (maksimal 31 karakter).
     */
    public function title(): string;

    /**
     * @return list<string> judul kolom; kolom pertama selalu nama unit
     */
    public function headings(): array;

    /**
     * Baris per unit (dan rinciannya) untuk satu bulan, dibatasi cakupan.
     *
     * @return list<list<string|int|float>>
     */
    public function rows(ReportPeriod $period, UnitScope $scope): array;

    /**
     * Nama besaran yang dipakai grafik tren, misalnya "Klik layanan".
     */
    public function trendLabel(): string;

    /**
     * Jumlah per bulan untuk grafik tren, dari bulan terlama ke $until.
     *
     * @return array<string, int|float> kunci YYYY-MM
     */
    public function monthlyTotals(ReportPeriod $until, int $months, UnitScope $scope): array;
}
