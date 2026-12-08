<?php

use App\Modules\Hub\Http\Controllers\GoController;
use App\Modules\Hub\Livewire\Home;
use App\Modules\Hub\Livewire\ServicePage;
use Illuminate\Support\Facades\Route;

/*
| Sisi pengguna Hub. Katalog terbuka tanpa login (K6).
*/

Route::middleware('web')->group(function (): void {
    Route::livewire('/', Home::class)->name('home');
    Route::livewire('/layanan/{slug}', ServicePage::class)->name('services.show');
    Route::view('/tentang', 'hub::about')->name('about');
    Route::get('/go/{slug}', GoController::class)->name('go');
});
