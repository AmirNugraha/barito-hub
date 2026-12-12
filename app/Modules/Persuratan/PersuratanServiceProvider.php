<?php

namespace App\Modules\Persuratan;

use App\Modules\Persuratan\Filament\PersuratanPanelProvider;
use App\Modules\Persuratan\Reports\LetterNumberSource;
use App\Modules\Persuratan\Support\LetterUnitReferences;
use Illuminate\Support\ServiceProvider;

/**
 * Modul Persuratan (template dan register nomor surat keluar).
 * S4: data, penomoran, dan tes konkurensi. S5: panel /persuratan dan rute unduh template.
 * Tabel memakai prefiks surat_.
 */
final class PersuratanServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(PersuratanPanelProvider::class);

        // Unit yang dirujuk register nomor tidak boleh dihapus (UnitPolicy).
        $this->app->tag([LetterUnitReferences::class], 'units.references');

        // Nomor surat per seksi untuk dashboard pimpinan dan laporan bulanan (S8a).
        $this->app->tag([LetterNumberSource::class], 'reports.unit_sources');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');
    }
}
