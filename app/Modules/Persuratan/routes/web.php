<?php

use App\Modules\Persuratan\Http\Controllers\TemplateDownloadController;
use App\Shared\Support\PublicId;
use Illuminate\Support\Facades\Route;

// Unduh template lewat rute khusus (bukan /berkas) agar versi lama tidak bisa
// diambil dengan UUID berkas; hak akses diperiksa TemplatePolicy (S5). Parameter = ULID,
// dan tautan wajib bertanda tangan serta berbatas waktu (ADR 0011).
Route::middleware(['web', 'auth', 'signed:relative', 'throttle:files'])->group(function (): void {
    Route::get('/persuratan/template/{template}/unduh', [TemplateDownloadController::class, 'current'])
        ->where('template', PublicId::PATTERN)
        ->name('persuratan.templates.download');

    Route::get('/persuratan/template/versi/{version}/unduh', [TemplateDownloadController::class, 'version'])
        ->where('version', PublicId::PATTERN)
        ->name('persuratan.template-versions.download');
});
