<?php

use App\Shared\Http\Controllers\FileDownloadController;
use Illuminate\Support\Facades\Route;

// Tautan berkas hanya sah bila bertanda tangan dan belum kedaluwarsa (SignedLink, ADR 0011);
// hak akses tetap diperiksa StoredFilePolicy.
Route::middleware(['web', 'signed:relative', 'throttle:files'])->group(function (): void {
    Route::get('/berkas/{file}', FileDownloadController::class)->name('files.show');
});
