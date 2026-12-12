<?php

use App\Modules\Persuratan\Http\Controllers\TemplateDownloadController;
use Illuminate\Support\Facades\Route;

// Unduh template lewat rute khusus (bukan /berkas) agar versi lama tidak bisa
// diambil dengan UUID berkas; hak akses diperiksa TemplatePolicy (S5).
Route::middleware(['web', 'auth', 'throttle:files'])->group(function (): void {
    Route::get('/persuratan/template/{template}/unduh', [TemplateDownloadController::class, 'current'])
        ->whereNumber('template')
        ->name('persuratan.templates.download');

    Route::get('/persuratan/template/versi/{version}/unduh', [TemplateDownloadController::class, 'version'])
        ->whereNumber('version')
        ->name('persuratan.template-versions.download');
});
