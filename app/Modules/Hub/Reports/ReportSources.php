<?php

namespace App\Modules\Hub\Reports;

use App\Shared\Contracts\UnitReportSource;
use Illuminate\Contracts\Container\Container;

/**
 * Daftar sumber laporan yang didaftarkan modul aktif lewat tag
 * "reports.unit_sources". Modul yang dimatikan otomatis tidak ikut.
 */
final class ReportSources
{
    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @return list<UnitReportSource>
     */
    public function all(): array
    {
        $sources = [];

        foreach ($this->container->tagged('reports.unit_sources') as $source) {
            if ($source instanceof UnitReportSource) {
                $sources[] = $source;
            }
        }

        return $sources;
    }

    public function find(string $key): ?UnitReportSource
    {
        foreach ($this->all() as $source) {
            if ($source->key() === $key) {
                return $source;
            }
        }

        return null;
    }
}
