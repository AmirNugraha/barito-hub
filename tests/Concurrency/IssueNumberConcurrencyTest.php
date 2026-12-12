<?php

use App\Modules\Persuratan\Models\Counter;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\User;

/*
| AC09: dua permintaan nomor bersamaan menghasilkan dua nomor berbeda dan
| berurutan. Tes ini memakai MySQL sungguhan dan beberapa proses PHP yang
| berjalan paralel (tests/Concurrency/issue-worker.php), karena SQLite tidak
| punya SELECT ... FOR UPDATE. Dilewati otomatis bila driver bukan MySQL.
|
| Lokal:  DB_CONNECTION=mysql DB_DATABASE=hub_barito_test vendor/bin/pest tests/Concurrency
| CI:     langkah "Tes konkurensi (MySQL)" di job tests.
*/

beforeEach(function () {
    prepareConcurrencyDatabase(['surat_outgoing', 'surat_counters']);
    seedPersuratan();
    $this->operator = createLetterOperator();
});

/**
 * @param  list<array{count?: int, hold_ms?: int, delay_ms?: int, input?: array<string, mixed>}>  $jobs
 * @return list<array{sequences: list<int>, numbers: list<string>, started: float, finished: float, late: bool}>
 */
function runIssueWorkers(User $operator, array $jobs): array
{
    /** @var list<array{sequences: list<int>, numbers: list<string>, started: float, finished: float, late: bool}> */
    return runWorkers('issue-worker.php', array_map(fn (array $job): array => [
        'delay_ms' => $job['delay_ms'] ?? 0,
        'count' => $job['count'] ?? 1,
        'hold_ms' => $job['hold_ms'] ?? 0,
        'operator_id' => $operator->id,
        'input' => letterInput($job['input'] ?? []),
    ], $jobs));
}

it('dua permintaan bersamaan mendapat dua nomor berbeda dan berurutan; yang kedua menunggu kunci', function () {
    // Baris counter sudah ada: yang diuji murni SELECT ... FOR UPDATE.
    Counter::query()->create(['document_type_id' => typeId('S'), 'year' => now()->year, 'last_number' => 0]);

    // Pekerja A mengambil nomor lalu menahan transaksi 500 ms; B mulai 100 ms kemudian.
    [$a, $b] = runIssueWorkers($this->operator, [
        ['hold_ms' => 500],
        ['delay_ms' => 100],
    ]);

    expect($a['late'] || $b['late'])->toBeFalse('pekerja terlambat mencapai barrier; naikkan barrierSeconds')
        ->and($a['sequences'])->toBe([1])
        ->and($b['sequences'])->toBe([2])
        ->and($a['numbers'][0])->not->toBe($b['numbers'][0])
        // B baru selesai setelah A commit: ia menunggu kunci baris counter.
        ->and($b['finished'])->toBeGreaterThanOrEqual($a['started'] + 0.5)
        ->and($b['finished'] - $b['started'])->toBeGreaterThan(0.3);
});

it('enam pekerja x 10 nomor menghasilkan 60 nomor unik 1 sampai 60 tanpa celah', function () {
    $results = runIssueWorkers($this->operator, array_fill(0, 6, ['count' => 10]));

    $sequences = collect($results)->pluck('sequences')->flatten()->sort()->values()->all();

    expect($sequences)->toBe(range(1, 60))
        ->and(collect($results)->pluck('numbers')->flatten()->unique()->count())->toBe(60)
        ->and(OutgoingLetter::query()->count())->toBe(60)
        ->and(OutgoingLetter::query()->distinct()->count('full_number'))->toBe(60)
        ->and(Counter::query()->where('document_type_id', typeId('S'))->where('year', now()->year)->value('last_number'))->toBe(60);
});

it('pergantian tahun serentak: counter tahun baru dibuat sekali dan nomor mulai dari 1', function () {
    $lastYear = now()->subYear()->year;
    Counter::query()->create(['document_type_id' => typeId('S'), 'year' => $lastYear, 'last_number' => 41]);

    $results = runIssueWorkers($this->operator, [
        ...array_fill(0, 4, []),
        ['input' => ['letter_date' => now()->subYear()->endOfYear()->toDateString()]],
    ]);

    $thisYear = collect($results)->take(4)->pluck('sequences')->flatten()->sort()->values()->all();

    expect($thisYear)->toBe([1, 2, 3, 4])
        ->and($results[4]['sequences'])->toBe([42])
        ->and(Counter::query()->where('document_type_id', typeId('S'))->orderBy('year')->pluck('last_number', 'year')->all())
        ->toBe([$lastYear => 42, now()->year => 4]);
});
