<?php

use App\Modules\Bmn\Actions\RecordRepair;
use App\Modules\Bmn\Actions\ReturnItem;
use App\Modules\Bmn\Data\RepairData;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/*
| AC10: barang berstatus dipinjam atau diperbaiki tidak bisa dipinjam;
| pengembalian mengubah status menjadi tersedia dan mengisi returned_at.
| Tes konkurensi peminjaman (MySQL) ada di tests/Concurrency.
*/

beforeEach(function () {
    $this->travelTo('2026-12-11 09:00:00');
    seedBmn();
    $this->operator = createBmnOperator();
    $this->item = registerItem($this->operator);
});

function returnItem(User $operator, Item $item, ItemCondition $condition = ItemCondition::Good): Loan
{
    return app(ReturnItem::class)($operator, $item, $condition);
}

it('meminjamkan barang: status dipinjam, kondisi keluar tercatat, kejadian tanpa keperluan', function () {
    $borrower = createUserWithRole('pegawai');
    $loan = borrowItem($this->operator, $this->item, $borrower, ['due_at' => '2026-12-14']);

    expect($this->item->fresh()?->status)->toBe(ItemStatus::Borrowed)
        ->and($loan->borrower_id)->toBe($borrower->id)
        ->and($loan->handled_by)->toBe($this->operator->id)
        ->and($loan->condition_out)->toBe(ItemCondition::Good)
        ->and($loan->borrowed_at->toDateTimeString())->toBe('2026-12-11 09:00:00')
        ->and($loan->due_at->toDateTimeString())->toBe('2026-12-14 23:59:59')
        ->and($this->item->fresh()?->openLoan?->id)->toBe($loan->id);

    $event = AppEvent::query()->where('event_type', 'bmn.loan.created')->sole();
    expect($event->metadata)->toEqual([
        'inventory_code' => $this->item->inventory_code,
        'unit_id' => $this->item->unit_id,
        'borrower_id' => $borrower->id,
        'due_at' => $loan->due_at->toIso8601String(),
    ])->and(json_encode($event->getAttributes()))->not->toContain('persemaian');
});

it('menolak peminjaman barang yang dipinjam, diperbaiki, tidak aktif, atau rusak berat', function (Closure $prepare, string $status) {
    $prepare($this->item, $this->operator);

    expect(fn () => borrowItem($this->operator, $this->item->fresh()))->toThrow(ValidationException::class, $status)
        ->and(Loan::query()->open()->count())->toBeLessThanOrEqual(1);
})->with([
    'dipinjam' => [fn (Item $item, User $op) => borrowItem($op, $item), 'Dipinjam'],
    'diperbaiki' => [fn (Item $item, User $op) => app(RecordRepair::class)($op, $item, new RepairData('Layar mati')), 'Diperbaiki'],
    'tidak aktif' => [fn (Item $item) => $item->update(['status' => ItemStatus::Inactive]), 'Tidak aktif'],
    'rusak berat' => [fn (Item $item) => $item->update(['condition' => ItemCondition::MajorDamage]), 'Rusak berat'],
]);

it('barang rusak ringan masih bisa dipinjam dengan kondisi keluar tercatat', function () {
    $this->item->update(['condition' => ItemCondition::MinorDamage]);

    expect(borrowItem($this->operator, $this->item)->condition_out)->toBe(ItemCondition::MinorDamage);
});

it('menolak peminjam nonaktif, keperluan kosong, dan jatuh tempo yang sudah lewat', function (Closure $overrides, string $field) {
    try {
        borrowItem($this->operator, $this->item, null, $overrides());
        $this->fail('ValidationException tidak dilempar');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }

    expect($this->item->fresh()?->status)->toBe(ItemStatus::Available);
})->with([
    'peminjam nonaktif' => [fn () => ['borrower_id' => createUserWithRole('pegawai', ['is_active' => false])->id], 'borrower_id'],
    'keperluan kosong' => [fn () => ['purpose' => '  '], 'purpose'],
    'jatuh tempo lewat' => [fn () => ['due_at' => '2026-12-10 12:00'], 'due_at'],
]);

it('mengembalikan barang: returned_at terisi, status tersedia, kondisi diperbarui', function () {
    $loan = borrowItem($this->operator, $this->item);
    $this->travelTo('2026-12-13 15:30:00');

    $returned = returnItem($this->operator, $this->item, ItemCondition::MinorDamage);

    expect($returned->id)->toBe($loan->id)
        ->and($returned->returned_at?->toDateTimeString())->toBe('2026-12-13 15:30:00')
        ->and($returned->condition_in)->toBe(ItemCondition::MinorDamage)
        ->and($returned->returned_handled_by)->toBe($this->operator->id)
        ->and($this->item->fresh()?->status)->toBe(ItemStatus::Available)
        ->and($this->item->fresh()?->condition)->toBe(ItemCondition::MinorDamage)
        ->and(AppEvent::query()->where('event_type', 'bmn.loan.returned')->sole()->metadata['late'])->toBeFalse();

    // Setelah kembali, barang bisa dipinjam lagi.
    expect(borrowItem($this->operator, $this->item->fresh())->id)->not->toBe($loan->id);
});

it('pengembalian lewat jatuh tempo ditandai terlambat dan scope overdue menemukannya', function () {
    $loan = borrowItem($this->operator, $this->item, null, ['due_at' => '2026-12-12 12:00']);

    expect(Loan::query()->overdue()->count())->toBe(0);
    $this->travelTo('2026-12-12 12:01:00');
    expect(Loan::query()->overdue()->pluck('id')->all())->toBe([$loan->id]);

    returnItem($this->operator, $this->item);

    expect(Loan::query()->overdue()->count())->toBe(0)
        ->and(AppEvent::query()->where('event_type', 'bmn.loan.returned')->sole()->metadata['late'])->toBeTrue();
});

it('barang yang tidak dipinjam tidak bisa dikembalikan, dan pengembalian ganda ditolak', function () {
    expect(fn () => returnItem($this->operator, $this->item))->toThrow(ValidationException::class);

    borrowItem($this->operator, $this->item);
    returnItem($this->operator, $this->item);

    expect(fn () => returnItem($this->operator, $this->item))->toThrow(ValidationException::class)
        ->and(AppEvent::query()->where('event_type', 'bmn.loan.returned')->count())->toBe(1);
});

it('hanya Operator BMN aktif yang boleh mencatat pinjam dan kembali', function (Closure $makeUser) {
    $user = $makeUser();

    expect(fn () => borrowItem($user, $this->item))->toThrow(AuthorizationException::class);

    borrowItem($this->operator, $this->item);

    expect(fn () => returnItem($user, $this->item))->toThrow(AuthorizationException::class)
        ->and($this->item->fresh()?->status)->toBe(ItemStatus::Borrowed);
})->with([
    'pegawai' => fn () => createUserWithRole('pegawai'),
    'administrator' => fn () => createAdministrator(),
    'operator BMN nonaktif' => fn () => createBmnOperator(['is_active' => false]),
]);

it('basis data menolak pinjaman terbuka kedua untuk barang yang sama', function () {
    $loan = borrowItem($this->operator, $this->item);
    $copy = collect($loan->getAttributes())->except(['id', 'open_item_id', 'created_at', 'updated_at'])->all();

    expect(fn () => Loan::query()->insert($copy))->toThrow(UniqueConstraintViolationException::class);

    // Pinjaman yang sudah kembali tidak ikut dibatasi.
    Loan::query()->insert([...$copy, 'returned_at' => now(), 'borrowed_at' => now()->subMonth()]);
    expect(Loan::query()->where('item_id', $this->item->id)->count())->toBe(2);
});

it('riwayat peminjaman tidak bisa dihapus', function () {
    $loan = borrowItem($this->operator, $this->item);

    expect(fn () => $loan->delete())->toThrow(LogicException::class);
});
