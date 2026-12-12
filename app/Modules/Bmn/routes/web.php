<?php

use App\Modules\Bmn\Http\Controllers\ItemLabelController;
use Illuminate\Support\Facades\Route;

// Label QR barang (S7, AC10). Rute di luar panel /bmn agar URL di label
// tetap pendek; slug resource barang di panel adalah "items", bukan "barang".
Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/bmn/barang/{code}', [ItemLabelController::class, 'open'])
        ->where('code', '[A-Za-z]{3}-[0-9]{1,10}')
        ->name('bmn.items.label');

    Route::get('/bmn/label/cetak', [ItemLabelController::class, 'print'])
        ->name('bmn.labels.print');
});
