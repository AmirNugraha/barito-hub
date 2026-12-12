<?php

namespace App\Modules\Bmn;

use App\Modules\Bmn\Filament\BmnPanelProvider;
use App\Modules\Bmn\Reports\ItemSource;
use App\Modules\Bmn\Support\BmnUnitReferences;
use Illuminate\Support\ServiceProvider;

/**
 * Modul BMN (perangkat elektronik: lokasi, peminjaman, perbaikan).
 * S6: data, peminjaman, pemindahan, dan perbaikan. S7: panel /bmn, label QR,
 * laporan XLSX, dan impor data awal. Tabel memakai prefiks bmn_.
 */
final class BmnServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(BmnPanelProvider::class);

        // Seksi penanggung jawab barang tidak boleh dihapus (UnitPolicy).
        $this->app->tag([BmnUnitReferences::class], 'units.references');

        // Angka BMN per seksi untuk dashboard pimpinan dan laporan bulanan (S8a).
        $this->app->tag([ItemSource::class], 'reports.unit_sources');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'bmn');
    }
}
