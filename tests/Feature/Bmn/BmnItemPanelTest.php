<?php

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Filament\Resources\Categories\Pages\ManageCategories;
use App\Modules\Bmn\Filament\Resources\Items\Pages\CreateItem;
use App\Modules\Bmn\Filament\Resources\Items\Pages\EditItem;
use App\Modules\Bmn\Filament\Resources\Items\Pages\ListItems;
use App\Modules\Bmn\Filament\Resources\Items\Pages\ViewItem;
use App\Modules\Bmn\Filament\Resources\Items\RelationManagers\RepairsRelationManager;
use App\Modules\Bmn\Filament\Resources\Loans\Pages\ListLoans;
use App\Modules\Bmn\Filament\Resources\Locations\Pages\ManageLocations;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\AppEvent;
use App\Shared\Models\StoredFile;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Alur Operator BMN di panel (AC10): daftar barang dengan foto, ubah data,
| pinjam, kembali, pindah lokasi, lapor kerusakan, dan perbaikan.
*/

beforeEach(function () {
    Storage::fake('local');
    seedBmn();
    Filament::setCurrentPanel('bmn');
    $this->operator = createBmnOperator();
    $this->actingAs($this->operator);
});

it('mendaftarkan barang beserta foto lewat panel', function () {
    Livewire::test(CreateItem::class)
        ->fillForm(array_merge(itemInput(['name' => 'Printer warna', 'asset_code' => '3.10.02.03.003', 'nup' => 7]), [
            'photo' => UploadedFile::fake()->image('printer.jpg', 120, 90),
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $item = Item::query()->where('name', 'Printer warna')->sole();
    $photo = StoredFile::query()->findOrFail($item->photo_file_id);

    expect($item->inventory_code)->toBe(Item::codeFor($item->id))
        ->and($item->locationHistories()->count())->toBe(1)
        ->and($photo->category)->toBe(FileCategory::ItemPhoto)
        ->and($photo->fileable_id)->toBe($item->id)
        ->and(AppEvent::query()->where('event_type', 'bmn.item.photo_updated')->count())->toBe(1);
});

it('menolak kode barang dan NUP yang sudah terdaftar', function () {
    registerItem($this->operator, ['asset_code' => '3.10.02.03.003', 'nup' => 7]);

    Livewire::test(CreateItem::class)
        ->fillForm(itemInput(['name' => 'Ganda', 'asset_code' => '3.10.02.03.003', 'nup' => 7]))
        ->call('create')
        ->assertHasFormErrors(['asset_code']);
});

it('mengubah data barang tanpa mengubah lokasi dan mengganti foto lama', function () {
    $item = registerItem($this->operator);

    Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
        ->fillForm(['name' => 'Laptop rapat', 'photo' => UploadedFile::fake()->image('a.png', 50, 50)])
        ->call('save')
        ->assertHasNoFormErrors();

    $first = $item->refresh()->photo_file_id;

    Livewire::test(EditItem::class, ['record' => $item->getRouteKey()])
        ->fillForm(['photo' => UploadedFile::fake()->image('b.png', 50, 50)])
        ->call('save')
        ->assertHasNoFormErrors();

    $item->refresh();

    expect($item->name)->toBe('Laptop rapat')
        ->and($item->location_id)->toBe(locationId('Ruang TU'))
        ->and($item->photo_file_id)->not->toBe($first)
        ->and(StoredFile::query()->find($first))->toBeNull()
        ->and(AppEvent::query()->where('event_type', 'bmn.item.updated')->value('metadata'))
        ->toEqual(['inventory_code' => $item->inventory_code, 'changed_fields' => ['name']]);
});

it('meminjamkan dan menerima kembali barang dari halaman detail', function () {
    $item = registerItem($this->operator);
    $borrower = createUserWithRole('pegawai');

    Livewire::test(ViewItem::class, ['record' => $item->getRouteKey()])
        ->callAction('borrow', ['borrower_id' => $borrower->id, 'purpose' => 'Rapat koordinasi', 'due_at' => now()->addDays(2)->format('Y-m-d H:i')])
        ->assertHasNoActionErrors();

    expect($item->refresh()->status)->toBe(ItemStatus::Borrowed);

    // AC10: barang yang dipinjam tidak bisa dipinjam lagi.
    Livewire::test(ViewItem::class, ['record' => $item->getRouteKey()])
        ->assertActionHidden('borrow')
        ->callAction('return', ['condition_in' => ItemCondition::MinorDamage->value])
        ->assertHasNoActionErrors();

    $loan = $item->loans()->sole();

    expect($item->refresh()->status)->toBe(ItemStatus::Available)
        ->and($item->condition)->toBe(ItemCondition::MinorDamage)
        ->and($loan->returned_at)->not->toBeNull();
});

it('memindahkan barang dan mencatat riwayat lokasi', function () {
    $item = registerItem($this->operator);

    Livewire::test(ViewItem::class, ['record' => $item->getRouteKey()])
        ->callAction(TestAction::make('move'), ['location_id' => locationId('Gudang'), 'notes' => 'Penataan ulang'])
        ->assertHasNoActionErrors();

    Livewire::test(ViewItem::class, ['record' => $item->getRouteKey()])
        ->callAction(TestAction::make('move'), ['location_id' => locationId('Gudang')])
        ->assertHasActionErrors(['location_id']);

    expect($item->refresh()->location_id)->toBe(locationId('Gudang'))
        ->and($item->locationHistories()->count())->toBe(2);
});

it('mencatat kerusakan lalu menyelesaikan perbaikan dengan biaya', function () {
    $item = registerItem($this->operator);

    Livewire::test(ViewItem::class, ['record' => $item->getRouteKey()])
        ->callAction(TestAction::make('repair'), ['problem' => 'Layar berkedip'])
        ->assertHasNoActionErrors();

    expect($item->refresh()->status)->toBe(ItemStatus::UnderRepair);

    // AC10: barang yang diperbaiki tidak bisa dipinjam.
    Livewire::test(ViewItem::class, ['record' => $item->getRouteKey()])->assertActionHidden('borrow');

    $repair = $item->repairs()->sole();

    Livewire::test(RepairsRelationManager::class, ['ownerRecord' => $item, 'pageClass' => ViewItem::class])
        ->callAction(TestAction::make('progress')->table($repair), [
            'status' => RepairStatus::Finished->value,
            'action_taken' => 'Ganti kabel fleksibel',
            'technician_or_vendor' => 'Bengkel komputer',
            'cost' => '350000',
            'condition' => ItemCondition::Good->value,
        ])
        ->assertHasNoActionErrors();

    expect($repair->refresh()->status)->toBe(RepairStatus::Finished)
        ->and($repair->cost)->toBe('350000.00')
        ->and($item->refresh()->status)->toBe(ItemStatus::Available);
});

it('menerima pengembalian dari menu Peminjaman', function () {
    $loan = borrowItem($this->operator, registerItem($this->operator));

    Livewire::test(ListLoans::class)
        ->callAction(TestAction::make('return')->table($loan), ['condition_in' => ItemCondition::Good->value])
        ->assertHasNoActionErrors();

    expect($loan->refresh()->returned_at)->not->toBeNull();
});

it('mengarahkan aksi massal Cetak label ke halaman cetak', function () {
    $items = collect([registerItem($this->operator), registerItem($this->operator, ['name' => 'Proyektor'])]);

    Livewire::test(ListItems::class)
        ->callTableBulkAction('printLabels', $items)
        ->assertRedirect(route('bmn.labels.print', ['items' => $items->pluck('public_id')->implode(',')]));
});

it('mengelola kategori dan lokasi lewat panel', function () {
    Livewire::test(ManageCategories::class)
        ->callAction('create', ['name' => 'Perangkat jaringan', 'sort_order' => 90, 'is_active' => true])
        ->assertHasNoActionErrors();

    Livewire::test(ManageCategories::class)
        ->callAction('create', ['name' => 'Perangkat jaringan', 'sort_order' => 91, 'is_active' => true])
        ->assertHasActionErrors(['name']);

    Livewire::test(ManageLocations::class)
        ->callAction('create', ['building' => 'Gedung Utama', 'room' => 'Ruang Rapat', 'is_active' => true])
        ->assertHasNoActionErrors();

    Livewire::test(ManageLocations::class)
        ->callAction('create', ['building' => 'Gedung Utama', 'room' => 'Gudang', 'is_active' => true])
        ->assertHasActionErrors(['room']);

    expect(Category::query()->where('name', 'Perangkat jaringan')->exists())->toBeTrue()
        ->and(Location::query()->where('room', 'Ruang Rapat')->exists())->toBeTrue()
        ->and(AppEvent::query()->where('event_type', 'bmn.reference.saved')->count())->toBe(2);
});
