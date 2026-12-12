<?php

namespace App\Modules\Bmn;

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
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
