<?php

use App\Shared\Http\Controllers\FileDownloadController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'throttle:files'])->group(function (): void {
    Route::get('/berkas/{file}', FileDownloadController::class)->name('files.show');
});
