<?php

use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Loan;

/*
| AC10: barang yang sedang dipinjam tidak bisa dipinjam, termasuk bila tiga
| operator menekan tombol pinjam pada saat yang sama. MySQL sungguhan dan
| proses paralel (tests/Concurrency/borrow-worker.php); dilewati di SQLite.
*/

beforeEach(function () {
    prepareConcurrencyDatabase(['bmn_loans', 'bmn_repairs', 'bmn_location_histories', 'bmn_items']);
    seedBmn();
});

it('tiga peminjaman bersamaan atas barang yang sama: hanya satu berhasil', function () {
    $operator = createBmnOperator();
    $item = registerItem($operator);
    $borrowers = [createUserWithRole('pegawai'), createUserWithRole('pegawai'), createUserWithRole('pegawai')];

    $results = runWorkers('borrow-worker.php', array_map(fn ($borrower): array => [
        'operator_id' => $operator->id,
        'item_id' => $item->id,
        'borrower_id' => $borrower->id,
    ], $borrowers));

    $succeeded = collect($results)->where('ok', true);

    expect(collect($results)->contains('late', true))->toBeFalse('pekerja terlambat mencapai barrier')
        ->and($succeeded)->toHaveCount(1)
        ->and(collect($results)->where('ok', false))->toHaveCount(2)
        ->and(collect($results)->where('ok', false)->pluck('error')->every(fn (string $error) => str_contains($error, 'Dipinjam')))->toBeTrue()
        ->and(Loan::query()->where('item_id', $item->id)->open()->pluck('id')->all())->toBe([$succeeded->first()['loan_id']])
        ->and($item->fresh()?->status)->toBe(ItemStatus::Borrowed);
});
