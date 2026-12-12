<?php

namespace App\Modules\Bmn;

use App\Modules\Bmn\Reports\ItemSource;
use App\Modules\Bmn\Support\BmnUnitReferences;
use Illuminate\Support\ServiceProvider;

/**
 * Modul BMN (perangkat elektronik: lokasi, peminjaman, perbaikan).
 * S6: data, peminjaman, pemindahan, dan perbaikan; panel /bmn menyusul di S7.
 * Tabel memakai prefiks bmn_.
 */
final class BmnServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Seksi penanggung jawab barang tidak boleh dihapus (UnitPolicy).
        $this->app->tag([BmnUnitReferences::class], 'units.references');

        // Angka BMN per seksi untuk dashboard pimpinan dan laporan bulanan (S8a).
        $this->app->tag([ItemSource::class], 'reports.unit_sources');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
