<?php

use App\Modules\Persuratan\database\seeders\NumberFormatSeeder;
use App\Modules\Persuratan\Numbering\LetterNumberFormatter;
use App\Modules\Persuratan\Numbering\NumberParts;
use Carbon\CarbonImmutable;

/*
| AC09: nomor mengikuti pola format. Formatter murni: placeholder, bulan
| Romawi, kode unit, dan nol di depan; pola tidak sah ditolak.
*/

function parts(int $sequence = 12, string $date = '2026-12-11'): NumberParts
{
    return new NumberParts($sequence, 'S', 'KEU.01.03', 'TU', CarbonImmutable::parse($date));
}

it('mengisi pola bawaan dengan jenis, urut, klasifikasi, unit, bulan Romawi, dan tahun', function () {
    expect(app(LetterNumberFormatter::class)->format(NumberFormatSeeder::DEFAULT_PATTERN, parts()))
        ->toBe('S.12/KEU.01.03/TU/XII/2026');
});

it('mengubah bulan menjadi angka Romawi', function (string $date, string $roman) {
    expect(app(LetterNumberFormatter::class)->format('{jenis}-{urut}/{bulan_romawi}/{tahun}', parts(1, $date)))
        ->toBe("S-1/{$roman}/".substr($date, 0, 4));
})->with([
    ['2026-01-02', 'I'], ['2026-04-30', 'IV'], ['2026-07-01', 'VII'], ['2026-09-15', 'IX'], ['2027-12-31', 'XII'],
]);

it('mendukung {urut:N} dengan nol di depan dan {bulan} dua digit', function () {
    expect(app(LetterNumberFormatter::class)->format('{unit}/{jenis}/{urut:3}/{bulan}/{tahun}', parts(7, '2026-03-05')))
        ->toBe('TU/S/007/03/2026')
        ->and(app(LetterNumberFormatter::class)->format('{jenis}{urut:3}{tahun}', parts(1234)))
        ->toBe('S12342026');
});

it('menolak pola tidak sah dengan pesan berbahasa Indonesia', function (string $pattern, string $message) {
    $formatter = app(LetterNumberFormatter::class);

    expect($formatter->errors($pattern))->toContain($message)
        ->and(fn () => $formatter->format($pattern, parts()))->toThrow(InvalidArgumentException::class);
})->with([
    'tanpa {jenis}' => ['{urut}/{tahun}', 'Pola nomor wajib memuat {jenis}.'],
    'tanpa {urut}' => ['{jenis}/{tahun}', 'Pola nomor wajib memuat {urut}.'],
    'tanpa {tahun}' => ['{jenis}.{urut}', 'Pola nomor wajib memuat {tahun}.'],
    'placeholder asing' => ['{jenis}.{urut}/{seksi}/{tahun}', 'Placeholder {seksi} tidak dikenal.'],
    'padding terlalu panjang' => ['{jenis}.{urut:9}/{tahun}', 'Placeholder {urut:9} tidak sah: hanya {urut:N} dengan N 1 sampai 6.'],
    'padding bukan pada urut' => ['{jenis}.{urut}/{tahun:2}', 'Placeholder {tahun:2} tidak sah: hanya {urut:N} dengan N 1 sampai 6.'],
    'kurung lepas' => ['{jenis}.{urut}/{tahun}}', 'Pola nomor memuat kurung kurawal yang bukan placeholder.'],
]);

it('pola bawaan sah', function () {
    expect(app(LetterNumberFormatter::class)->errors(NumberFormatSeeder::DEFAULT_PATTERN))->toBe([]);
});
