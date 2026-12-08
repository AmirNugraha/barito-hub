<?php

use App\Modules\Bmn\BmnServiceProvider;
use App\Modules\Hub\HubServiceProvider;
use App\Modules\Persuratan\PersuratanServiceProvider;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Support\Facades\Storage;

it('memakai nama, locale, dan zona waktu Barito Hub', function () {
    expect(config('app.name'))->toBe('Barito Hub')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Makassar')
        ->and(now()->getTimezone()->getName())->toBe('Asia/Makassar');
});

it('memakai disk privat storage/app/private sebagai disk bawaan', function () {
    expect(config('filesystems.default'))->toBe('local')
        ->and(config('filesystems.disks.local.root'))->toBe(storage_path('app/private'))
        ->and(config('filesystems.disks.local.serve'))->toBeFalse()
        ->and(Storage::disk()->path('contoh.txt'))->toBe(storage_path('app/private'.DIRECTORY_SEPARATOR.'contoh.txt'));
});

it('mendaftarkan semua modul yang aktif', function () {
    expect(app()->getProviders(HubServiceProvider::class))->not->toBeEmpty()
        ->and(app()->getProviders(PersuratanServiceProvider::class))->not->toBeEmpty()
        ->and(app()->getProviders(BmnServiceProvider::class))->not->toBeEmpty();
});

it('tidak mendaftarkan modul yang dinonaktifkan', function () {
    config()->set('modules.bmn.enabled', false);
    config()->set('modules.persuratan.enabled', false);

    $providers = (new ModuleServiceProvider(app()))->enabledProviders();

    expect($providers)->toBe([HubServiceProvider::class]);
});

it('menampilkan halaman awal', function () {
    $this->get('/')->assertOk()->assertSee('Barito Hub');
});
