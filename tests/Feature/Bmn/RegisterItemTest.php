<?php

use App\Modules\Bmn\database\seeders\CategorySeeder;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Shared\Enums\FileCategory;
use App\Shared\Enums\FileClassification;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Support\PublicId;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/*
| Pendaftaran barang BMN: kode inventaris untuk label QR, penempatan pertama
| di riwayat lokasi, kode barang + NUP unik, dan unit yang dirujuk tetap ada.
*/

beforeEach(function () {
    $this->travelTo('2026-12-11 09:00:00');
    seedBmn();
    $this->operator = createBmnOperator();
});

it('mendaftarkan barang dengan kode inventaris dan penempatan pertama', function () {
    $item = registerItem($this->operator, ['asset_code' => '3.10.02.01.002', 'nup' => 5, 'acquisition_year' => 2024]);

    expect($item->inventory_code)->toBe('BMN-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT))
        ->and($item->status)->toBe(ItemStatus::Available)
        ->and($item->condition)->toBe(ItemCondition::Good)
        ->and($item->asset_code)->toBe('3.10.02.01.002')
        ->and($item->nup)->toBe(5)
        ->and($item->locationHistories()->get(['from_location_id', 'to_location_id', 'moved_by'])->toArray())
        ->toBe([['from_location_id' => null, 'to_location_id' => locationId('Ruang TU'), 'moved_by' => $this->operator->id]])
        ->and(AppEvent::query()->where('event_type', 'bmn.item.created')->sole()->metadata)
        ->toEqual(['inventory_code' => $item->inventory_code, 'unit_id' => $item->unit_id, 'location_id' => $item->location_id]);
});

it('kode barang dan NUP diisi berpasangan dan pasangannya unik', function () {
    registerItem($this->operator, ['asset_code' => '3.10.02.01.002', 'nup' => 5]);

    expect(fn () => registerItem($this->operator, ['asset_code' => '3.10.02.01.002', 'nup' => 5]))->toThrow(ValidationException::class)
        ->and(fn () => registerItem($this->operator, ['asset_code' => '3.10.02.01.002']))->toThrow(ValidationException::class)
        ->and(fn () => registerItem($this->operator, ['nup' => 7]))->toThrow(ValidationException::class)
        ->and(registerItem($this->operator, ['asset_code' => '3.10.02.01.002', 'nup' => 6])->nup)->toBe(6)
        // Barang tanpa kode barang boleh lebih dari satu.
        ->and(registerItem($this->operator)->asset_code)->toBeNull()
        ->and(registerItem($this->operator)->asset_code)->toBeNull();

    $copy = Item::query()->where('nup', 5)->firstOrFail()->only(['category_id', 'location_id', 'unit_id', 'name', 'asset_code', 'nup']);
    expect(fn () => Item::query()->insert([...$copy, 'public_id' => PublicId::generate()]))->toThrow(UniqueConstraintViolationException::class);
});

it('menolak kategori, lokasi, atau seksi yang nonaktif dan tahun perolehan di masa depan', function (Closure $prepare, string $field) {
    $overrides = $prepare();

    try {
        registerItem($this->operator, $overrides);
        $this->fail('ValidationException tidak dilempar');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }
})->with([
    'kategori' => [fn () => tap([], fn () => Category::query()->update(['is_active' => false])), 'category_id'],
    'lokasi' => [fn () => tap([], fn () => Location::query()->update(['is_active' => false])), 'location_id'],
    'seksi' => [fn () => tap([], fn () => Unit::query()->where('code', 'TU')->update(['is_active' => false])), 'unit_id'],
    'tahun' => [fn () => ['acquisition_year' => 2027], 'acquisition_year'],
    'kondisi asing' => [fn () => ['condition' => 'hilang'], 'condition'],
]);

it('hanya Operator BMN aktif yang boleh mendaftarkan barang', function (Closure $makeUser) {
    expect(fn () => registerItem($makeUser()))->toThrow(AuthorizationException::class)
        ->and(Item::query()->count())->toBe(0);
})->with([
    'pegawai' => fn () => createUserWithRole('pegawai'),
    'operator persuratan' => fn () => createLetterOperator(),
    'administrator' => fn () => createAdministrator(),
    'operator BMN nonaktif' => fn () => createBmnOperator(['is_active' => false]),
]);

it('seksi penanggung jawab barang tidak bisa dihapus, termasuk bila barangnya sudah dihapus', function () {
    $admin = createAdministrator();
    $item = registerItem($this->operator);
    $item->delete();

    expect($admin->can('delete', $item->unit))->toBeFalse()
        ->and($admin->can('delete', Unit::query()->where('code', 'RHL')->firstOrFail()))->toBeTrue();
});

it('kategori foto barang: jpg, webp, atau png sampai 2 MB, klasifikasi internal', function () {
    expect(array_keys(FileCategory::ItemPhoto->allowedTypes()))->toBe(['jpg', 'jpeg', 'webp', 'png'])
        ->and(FileCategory::ItemPhoto->maxKilobytes())->toBe(2048)
        ->and(FileCategory::ItemPhoto->classification())->toBe(FileClassification::Internal)
        ->and(FileCategory::ItemPhoto->isImage())->toBeTrue();
});

it('seeder BMN aman dijalankan dua kali dan tidak membuat data UJI di luar local', function () {
    $this->seed(DatabaseSeeder::class);
    Category::query()->where('name', 'Drone')->update(['is_active' => false]);
    $this->seed(DatabaseSeeder::class);

    expect(Category::query()->orderBy('sort_order')->pluck('name')->all())->toBe(CategorySeeder::CATEGORIES)
        ->and(Category::query()->where('name', 'Drone')->value('is_active'))->toBeFalse()
        ->and(Item::query()->count())->toBe(0);
});
