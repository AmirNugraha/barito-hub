<?php

use App\Modules\Bmn\Actions\MoveItem;
use App\Modules\Bmn\Models\Location;
use App\Modules\Bmn\Models\LocationHistory;
use App\Shared\Models\AppEvent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/*
| AC10: pindah lokasi tercatat di riwayat.
*/

beforeEach(function () {
    $this->travelTo('2026-12-11 09:00:00');
    seedBmn();
    $this->operator = createBmnOperator();
    $this->item = registerItem($this->operator);
});

it('memindahkan barang dan mencatat riwayat dari penempatan pertama', function () {
    $this->travelTo('2026-12-12 10:00:00');
    app(MoveItem::class)($this->operator, $this->item, locationId('Gudang'), '  Disimpan selama renovasi  ');
    $this->travelTo('2026-12-20 08:00:00');
    app(MoveItem::class)($this->operator, $this->item->fresh(), locationId('Ruang TU'));

    $history = LocationHistory::query()->where('item_id', $this->item->id)->orderBy('moved_at')->get()
        ->map(fn (LocationHistory $h) => [$h->fromLocation?->room, $h->toLocation->room, $h->moved_at->toDateTimeString(), $h->notes])->all();

    expect($history)->toBe([
        [null, 'Ruang TU', '2026-12-11 09:00:00', null],
        ['Ruang TU', 'Gudang', '2026-12-12 10:00:00', 'Disimpan selama renovasi'],
        ['Gudang', 'Ruang TU', '2026-12-20 08:00:00', null],
    ])->and($this->item->fresh()?->location_id)->toBe(locationId('Ruang TU'))
        ->and(AppEvent::query()->where('event_type', 'bmn.item.moved')->orderBy('id')->first()?->metadata)
        ->toEqual(['inventory_code' => $this->item->inventory_code, 'from_location_id' => locationId('Ruang TU'), 'to_location_id' => locationId('Gudang')]);
});

it('barang yang sedang dipinjam tetap bisa dipindah tempat simpannya', function () {
    borrowItem($this->operator, $this->item);

    app(MoveItem::class)($this->operator, $this->item, locationId('Gudang'));

    expect($this->item->fresh()?->location_id)->toBe(locationId('Gudang'));
});

it('menolak lokasi yang sama, nonaktif, atau tidak ada', function (Closure $location) {
    expect(fn () => app(MoveItem::class)($this->operator, $this->item, $location()))->toThrow(ValidationException::class)
        ->and(LocationHistory::query()->count())->toBe(1);
})->with([
    'sama' => fn () => locationId('Ruang TU'),
    'nonaktif' => fn () => tap(locationId('Gudang'), fn (int $id) => Location::query()->whereKey($id)->update(['is_active' => false])),
    'tidak ada' => fn () => 9999,
]);

it('hanya Operator BMN aktif yang boleh memindahkan barang', function () {
    expect(fn () => app(MoveItem::class)(createUserWithRole('pegawai'), $this->item, locationId('Gudang')))
        ->toThrow(AuthorizationException::class);
});

it('riwayat lokasi tidak bisa dihapus', function () {
    expect(fn () => LocationHistory::query()->firstOrFail()->delete())->toThrow(LogicException::class);
});
