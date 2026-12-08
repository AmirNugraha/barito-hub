<?php

namespace App\Modules\Bmn;

use Illuminate\Support\ServiceProvider;

/**
 * Modul BMN (perangkat elektronik: lokasi, peminjaman, perbaikan).
 * Dibangun di S6 dan S7; tabel memakai prefiks bmn_.
 */
final class BmnServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
    }
}
