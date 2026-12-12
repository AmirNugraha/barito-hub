<?php

use App\Modules\Persuratan\Actions\CancelLetterNumber;
use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

/*
| AC09: nomor batal tidak dipakai ulang dan tetap tampil di register beserta
| alasannya.
*/

beforeEach(function () {
    $this->travelTo('2026-12-11 09:00:00');
    seedPersuratan();
    $this->operator = createLetterOperator();
});

function cancelLetter(User $actor, OutgoingLetter $letter, string $reason = 'Salah tujuan surat, diterbitkan ulang'): OutgoingLetter
{
    return app(CancelLetterNumber::class)($actor, $letter, $reason);
}

it('membatalkan nomor dengan alasan, dan nomor itu tidak dipakai ulang', function () {
    $first = issueLetter($this->operator);
    $cancelled = cancelLetter($this->operator, $first, '  Salah tujuan surat, diterbitkan ulang  ');
    $next = issueLetter($this->operator);

    expect($cancelled->status)->toBe(LetterStatus::Cancelled)
        ->and($cancelled->cancel_reason)->toBe('Salah tujuan surat, diterbitkan ulang')
        ->and($cancelled->cancelled_by)->toBe($this->operator->id)
        ->and($cancelled->cancelled_at?->toDateTimeString())->toBe('2026-12-11 09:00:00')
        ->and($next->full_number)->toBe('S.2/KEU.01.03/TU/XII/2026');

    // Register tetap memuat nomor batal beserta alasannya.
    expect(OutgoingLetter::query()->orderBy('sequence')->get(['full_number', 'status', 'cancel_reason'])->toArray())->toBe([
        ['full_number' => 'S.1/KEU.01.03/TU/XII/2026', 'status' => 'batal', 'cancel_reason' => 'Salah tujuan surat, diterbitkan ulang'],
        ['full_number' => 'S.2/KEU.01.03/TU/XII/2026', 'status' => 'terpakai', 'cancel_reason' => null],
    ]);
});

it('mencatat surat.number.cancelled dan jejak perubahan status', function () {
    $letter = cancelLetter($this->operator, issueLetter($this->operator));

    expect(AppEvent::query()->where('event_type', 'surat.number.cancelled')->sole()->metadata)
        ->toEqual(['full_number' => $letter->full_number, 'document_type_id' => $letter->document_type_id])
        ->and(Activity::query()->where('log_name', 'persuratan')->where('event', 'updated')->sole()->properties['attributes'] ?? null)
        ->toBe(['status' => 'batal', 'cancel_reason' => 'Salah tujuan surat, diterbitkan ulang']);
});

it('alasan pembatalan wajib 10 sampai 500 karakter', function (string $reason) {
    $letter = issueLetter($this->operator);

    expect(fn () => cancelLetter($this->operator, $letter, $reason))->toThrow(ValidationException::class)
        ->and($letter->fresh()?->status)->toBe(LetterStatus::Used);
})->with(['kosong' => '', 'spasi' => '          ', 'pendek' => 'salah', 'panjang' => str_repeat('a', 501)]);

it('nomor yang sudah batal tidak bisa dibatalkan lagi', function () {
    $letter = issueLetter($this->operator);
    cancelLetter($this->operator, $letter);

    expect(fn () => cancelLetter($this->operator, $letter, 'Alasan kedua yang berbeda'))->toThrow(ValidationException::class)
        ->and($letter->fresh()?->cancel_reason)->toBe('Salah tujuan surat, diterbitkan ulang')
        ->and(AppEvent::query()->where('event_type', 'surat.number.cancelled')->count())->toBe(1);
});

it('hanya Operator Persuratan aktif yang boleh membatalkan nomor', function (Closure $makeUser) {
    $letter = issueLetter($this->operator);

    expect(fn () => cancelLetter($makeUser(), $letter))->toThrow(AuthorizationException::class)
        ->and($letter->fresh()?->status)->toBe(LetterStatus::Used);
})->with([
    'pegawai' => fn () => createUserWithRole('pegawai'),
    'administrator' => fn () => createAdministrator(),
    'operator persuratan nonaktif' => fn () => createLetterOperator(['is_active' => false]),
]);

it('unit yang dirujuk register nomor tidak bisa dihapus administrator, hanya dinonaktifkan', function () {
    $admin = createAdministrator();
    $letter = issueLetter($this->operator);
    $used = $letter->unit;
    $unused = Unit::query()->where('code', 'PK')->firstOrFail();

    expect($admin->can('delete', $used))->toBeFalse()
        ->and($admin->can('update', $used))->toBeTrue()
        ->and($admin->can('delete', $unused))->toBeTrue();
});
