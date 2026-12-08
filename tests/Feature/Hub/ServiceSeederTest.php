<?php

use App\Modules\Hub\database\seeders\ServiceSeeder;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;

it('menanam enam layanan dan aman dijalankan ulang', function () {
    seedReferenceData();

    $this->seed(ServiceSeeder::class);
    $this->seed(ServiceSeeder::class);

    expect(Service::query()->count())->toBe(6)
        ->and(Application::query()->count())->toBe(2)
        ->and(Application::query()->where('is_active', true)->exists())->toBeFalse()
        ->and(Service::query()->where('slug', 'persuratan')->sole()->ownerUnit?->code)->toBe('TU');
});

it('tidak menghidupkan kembali layanan yang dihapus admin', function () {
    seedReferenceData();
    $this->seed(ServiceSeeder::class);

    Service::query()->where('slug', 'persuratan')->sole()->delete();
    $this->seed(ServiceSeeder::class);

    expect(Service::withTrashed()->where('slug', 'persuratan')->sole()->trashed())->toBeTrue()
        ->and(Service::withTrashed()->count())->toBe(6);
});
