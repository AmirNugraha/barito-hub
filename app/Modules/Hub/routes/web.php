<?php

use App\Modules\Hub\Auth\LocalLogin;
use App\Modules\Hub\Http\Controllers\AccessDeniedController;
use App\Modules\Hub\Http\Controllers\Auth\EmergencyLoginController;
use App\Modules\Hub\Http\Controllers\Auth\GoogleLoginController;
use App\Modules\Hub\Http\Controllers\Auth\LocalLoginController;
use App\Modules\Hub\Http\Controllers\Auth\LoginPageController;
use App\Modules\Hub\Http\Controllers\Auth\LogoutController;
use App\Modules\Hub\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Modules\Hub\Http\Controllers\GoController;
use App\Modules\Hub\Http\Controllers\MonthlyReportDownloadController;
use App\Modules\Hub\Livewire\Home;
use App\Modules\Hub\Livewire\ProposeService;
use App\Modules\Hub\Livewire\ServicePage;
use App\Shared\Support\PublicId;
use Illuminate\Support\Facades\Route;

/*
| Sisi pengguna Hub. Katalog terbuka tanpa login (K6); /go memeriksa akses.
| Batas laju didefinisikan di HubServiceProvider: go 60/menit, login 5/menit.
*/

Route::middleware('web')->group(function (): void {
    Route::livewire('/', Home::class)->name('home');
    Route::livewire('/layanan/{slug}', ServicePage::class)->name('services.show');
    Route::livewire('/usulan-layanan', ProposeService::class)->middleware('auth')->name('proposals.create');
    Route::view('/tentang', 'hub::about')->name('about');
    Route::get('/go/{slug}', GoController::class)->middleware('throttle:go')->name('go');
    Route::get('/akses-ditolak', AccessDeniedController::class)->name('access.denied');

    Route::middleware('guest')->group(function (): void {
        Route::get('/masuk', LoginPageController::class)->name('login');

        Route::middleware('throttle:login-google')->group(function (): void {
            Route::get('/auth/google/redirect', [GoogleLoginController::class, 'redirect'])->name('login.google');
            Route::get('/auth/google/callback', [GoogleLoginController::class, 'callback'])->name('login.google.callback');
        });

        Route::get('/masuk/darurat', [EmergencyLoginController::class, 'show'])->name('login.emergency');
        Route::post('/masuk/darurat', [EmergencyLoginController::class, 'store'])
            ->middleware('throttle:login')
            ->name('login.emergency.store');

        Route::get('/masuk/verifikasi', [TwoFactorChallengeController::class, 'show'])->name('login.two-factor');
        Route::post('/masuk/verifikasi', [TwoFactorChallengeController::class, 'store'])
            ->middleware('throttle:login')
            ->name('login.two-factor.store');
    });

    Route::post('/keluar', LogoutController::class)->middleware('auth')->name('logout');

    // Akun uji per peran (ADR 0012): rute hanya ada di APP_ENV local/testing, dan
    // controller tetap menolak (404) bila HUB_LOCAL_LOGIN tidak true.
    if (app()->environment(LocalLogin::ENVIRONMENTS)) {
        Route::get('/masuk/uji', [LocalLoginController::class, 'show'])->name('login.local');
        Route::post('/masuk/uji', [LocalLoginController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('login.local.store');
    }

    // Laporan bulanan per seksi (S8a): hak unduh diperiksa MonthlyReportPolicy (cakupan unit dan TOTP).
    // {report} = ULID; tautan wajib bertanda tangan dan berbatas waktu (ADR 0011).
    Route::get('/admin/laporan-bulanan/{report}/unduh', MonthlyReportDownloadController::class)
        ->middleware(['auth', 'signed:relative', 'throttle:files'])
        ->where('report', PublicId::PATTERN)
        ->name('reports.monthly.download');
});
