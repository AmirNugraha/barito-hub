<?php

use App\Modules\Bmn\Actions\RecordRepair;
use App\Modules\Bmn\Actions\UpdateRepairStatus;
use App\Modules\Bmn\Data\RepairData;
use App\Modules\Bmn\Data\RepairProgressData;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Repair;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/*
| Perbaikan: status barang mengikuti tahap perbaikan (ADR 0006); barang yang
| diperbaiki tidak bisa dipinjam (AC10).
*/

beforeEach(function () {
    $this->travelTo('2026-12-11 09:00:00');
    seedBmn();
    $this->operator = createBmnOperator();
    $this->item = registerItem($this->operator);
});

function reportRepair(User $operator, Item $item, string $problem = 'Layar berkedip dan mati sendiri'): Repair
{
    return app(RecordRepair::class)($operator, $item, RepairData::fromInput(['problem' => $problem, 'technician_or_vendor' => 'Bengkel komputer']));
}

function advanceRepair(User $operator, Repair $repair, array $input): Repair
{
    return app(UpdateRepairStatus::class)($operator, $repair, RepairProgressData::fromInput($input));
}

it('laporan kerusakan membuat barang diperbaiki sehingga tidak bisa dipinjam', function () {
    $repair = reportRepair($this->operator, $this->item);

    expect($repair->status)->toBe(RepairStatus::Reported)
        ->and($repair->reported_by)->toBe($this->operator->id)
        ->and($this->item->fresh()?->status)->toBe(ItemStatus::UnderRepair)
        ->and(fn () => borrowItem($this->operator, $this->item))->toThrow(ValidationException::class);

    $event = AppEvent::query()->where('event_type', 'bmn.repair.created')->sole();
    expect($event->metadata)->toEqual(['inventory_code' => $this->item->inventory_code, 'unit_id' => $this->item->unit_id])
        ->and(json_encode($event->getAttributes()))->not->toContain('berkedip');
});

it('tahap maju sampai selesai: barang tersedia lagi dengan kondisi, biaya, dan waktu selesai', function () {
    $repair = reportRepair($this->operator, $this->item);
    advanceRepair($this->operator, $repair, ['status' => 'dikerjakan', 'technician_or_vendor' => 'CV Servis Banjarbaru']);

    expect($this->item->fresh()?->status)->toBe(ItemStatus::UnderRepair);

    $this->travelTo('2026-12-15 14:00:00');
    $finished = advanceRepair($this->operator, $repair, ['status' => 'selesai', 'action_taken' => 'Ganti kabel fleksibel layar', 'cost' => '450000', 'condition' => 'rusak_ringan']);

    expect($finished->status)->toBe(RepairStatus::Finished)
        ->and($finished->cost)->toBe('450000.00')
        ->and($finished->technician_or_vendor)->toBe('CV Servis Banjarbaru')
        ->and($finished->action_taken)->toBe('Ganti kabel fleksibel layar')
        ->and($finished->finished_at?->toDateTimeString())->toBe('2026-12-15 14:00:00')
        ->and($this->item->fresh()?->status)->toBe(ItemStatus::Available)
        ->and($this->item->fresh()?->condition)->toBe(ItemCondition::MinorDamage)
        ->and(borrowItem($this->operator, $this->item->fresh())->id)->toBeInt();
});

it('perbaikan yang gagal membuat barang tidak aktif dan rusak berat', function () {
    $repair = reportRepair($this->operator, $this->item);
    advanceRepair($this->operator, $repair, ['status' => 'tidak_bisa_diperbaiki', 'action_taken' => 'Motherboard terbakar']);

    expect($this->item->fresh()?->status)->toBe(ItemStatus::Inactive)
        ->and($this->item->fresh()?->condition)->toBe(ItemCondition::MajorDamage)
        ->and($repair->fresh()?->finished_at)->not->toBeNull()
        ->and(AppEvent::query()->where('event_type', 'bmn.repair.updated')->sole()->metadata)
        ->toEqual(['inventory_code' => $this->item->inventory_code, 'status' => 'tidak_bisa_diperbaiki', 'cost' => null]);
});

it('tahap tidak bisa mundur atau diubah setelah selesai', function (array $first, string $next) {
    $repair = reportRepair($this->operator, $this->item);

    if ($first !== []) {
        advanceRepair($this->operator, $repair, $first);
    }

    expect(fn () => advanceRepair($this->operator, $repair->fresh(), ['status' => $next]))->toThrow(ValidationException::class);
})->with([
    'dilaporkan lagi' => [[], 'dilaporkan'],
    'dikerjakan ke dilaporkan' => [['status' => 'dikerjakan'], 'dilaporkan'],
    'dikerjakan lagi' => [['status' => 'dikerjakan'], 'dikerjakan'],
    'selesai ke dikerjakan' => [['status' => 'selesai'], 'dikerjakan'],
    'gagal ke selesai' => [['status' => 'tidak_bisa_diperbaiki'], 'selesai'],
]);

it('menolak kondisi rusak berat untuk perbaikan selesai dan biaya negatif', function (array $input) {
    $repair = reportRepair($this->operator, $this->item);

    expect(fn () => advanceRepair($this->operator, $repair, $input))->toThrow(ValidationException::class);
})->with([
    'rusak berat' => [['status' => 'selesai', 'condition' => 'rusak_berat']],
    'biaya negatif' => [['status' => 'selesai', 'cost' => '-1']],
    'tahap asing' => [['status' => 'batal']],
]);

it('menolak laporan untuk barang yang dipinjam, tidak aktif, atau sudah punya perbaikan terbuka', function (Closure $prepare) {
    $prepare($this->item, $this->operator);

    expect(fn () => reportRepair($this->operator, $this->item->fresh()))->toThrow(ValidationException::class)
        ->and(Repair::query()->count())->toBeLessThanOrEqual(1);
})->with([
    'dipinjam' => fn (Item $item, User $op) => borrowItem($op, $item),
    'tidak aktif' => fn (Item $item) => $item->update(['status' => ItemStatus::Inactive]),
    'perbaikan terbuka' => fn (Item $item, User $op) => reportRepair($op, $item),
]);

it('basis data menolak perbaikan terbuka kedua, tetapi riwayat yang selesai tidak dibatasi', function () {
    $repair = reportRepair($this->operator, $this->item);
    $copy = collect($repair->getAttributes())->except(['id', 'open_item_id', 'created_at', 'updated_at'])->all();

    expect(fn () => Repair::query()->insert([...$copy, 'status' => 'dikerjakan']))->toThrow(UniqueConstraintViolationException::class);

    Repair::query()->insert([...$copy, 'status' => 'selesai']);
    Repair::query()->insert([...$copy, 'status' => 'tidak_bisa_diperbaiki']);
    expect(Repair::query()->where('item_id', $this->item->id)->count())->toBe(3);
});

it('hanya Operator BMN aktif yang boleh mencatat perbaikan', function () {
    $pegawai = createUserWithRole('pegawai');

    expect(fn () => reportRepair($pegawai, $this->item))->toThrow(AuthorizationException::class);

    $repair = reportRepair($this->operator, $this->item);

    expect(fn () => advanceRepair($pegawai, $repair, ['status' => 'selesai']))->toThrow(AuthorizationException::class)
        ->and(fn () => $repair->delete())->toThrow(LogicException::class);
});
