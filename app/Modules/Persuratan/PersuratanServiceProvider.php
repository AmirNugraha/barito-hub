<?php

namespace App\Modules\Persuratan;

use Illuminate\Support\ServiceProvider;

/**
 * Modul Persuratan (template dan register nomor surat keluar).
 * Dibangun di S4 dan S5; tabel memakai prefiks surat_.
 */
final class PersuratanServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
