<?php

use App\Modules\Persuratan\Actions\ImportClassifications;
use App\Modules\Persuratan\database\seeders\ClassificationSeeder;
use App\Modules\Persuratan\database\seeders\DocumentTypeSeeder;
use App\Modules\Persuratan\database\seeders\NumberFormatSeeder;
use App\Modules\Persuratan\database\seeders\PersuratanLocalSeeder;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\NumberFormat;
use Database\Seeders\DatabaseSeeder;

/*
| Klasifikasi arsip Lampiran II Permenhut 4/2026 diimpor dari CSV yang diisi
| staf TU. Induk dan tingkat diturunkan dari kode; impor dan seeder idempoten.
*/

function classificationCsv(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'klas');
    file_put_contents($path, $content);

    return $path;
}

it('mengimpor kode dengan induk dan tingkat dari segmen kode, idempoten', function () {
    $path = classificationCsv("kode,nama,aktif\nKEU.01.03,Pelaksanaan anggaran,1\nKEU,Keuangan,1\nkeu.01,Anggaran,ya\nKEU.02,Lama,0\n");

    $first = app(ImportClassifications::class)($path);
    $second = app(ImportClassifications::class)($path);

    $rows = Classification::query()->with('parent')->orderBy('code')->get()
        ->map(fn (Classification $c) => [$c->code, $c->level, $c->parent?->code, $c->is_active])->all();

    expect($first)->toBe(['imported' => 4, 'errors' => []])
        ->and($second)->toBe(['imported' => 4, 'errors' => []])
        ->and($rows)->toBe([
            ['KEU', 1, null, true],
            ['KEU.01', 2, 'KEU', true],
            ['KEU.01.03', 3, 'KEU.01', true],
            ['KEU.02', 2, 'KEU', false],
        ]);
});

it('memperbarui nama dari CSV dan melaporkan baris yang tidak sah', function () {
    app(ImportClassifications::class)(classificationCsv("kode,nama\nKEU,Keuangan\n"));

    $result = app(ImportClassifications::class)(classificationCsv(
        "\u{FEFF}kode;nama\nKEU;Keuangan dan anggaran\nKEU..1;Rusak\nHK.01;Tanpa induk\nUM.01;\n\n"
    ));

    expect($result['imported'])->toBe(1)
        ->and($result['errors'])->toBe([
            'Baris 3: kode "KEU..1" tidak sah.',
            'Baris 5: nama klasifikasi kosong.',
            'Baris 4: induk "HK" belum ada.',
        ])
        ->and(Classification::query()->where('code', 'KEU')->value('name'))->toBe('Keuangan dan anggaran')
        ->and(Classification::query()->count())->toBe(1);
});

it('menolak CSV dengan header yang salah', function () {
    expect(app(ImportClassifications::class)(classificationCsv("code,name\nKEU,Keuangan\n")))
        ->toBe(['imported' => 0, 'errors' => ['Header CSV harus kode,nama atau kode,nama,aktif.']]);
});

it('berkas CSV klasifikasi di repositori hanya berisi header sampai diisi staf TU', function () {
    expect(trim((string) file_get_contents(base_path(ClassificationSeeder::CSV_PATH))))->toBe('kode,nama,aktif');
});

it('seeder Persuratan aman dijalankan dua kali dan tidak menimpa perubahan operator', function () {
    $this->seed(DatabaseSeeder::class);
    NumberFormat::query()->update(['pattern' => '{jenis}/{urut:3}/{tahun}']);
    DocumentType::query()->where('code', 'S')->update(['name' => 'Surat Dinas (diubah)']);
    $this->seed(DatabaseSeeder::class);

    expect(NumberFormat::query()->count())->toBe(1)
        ->and(NumberFormat::query()->value('pattern'))->toBe('{jenis}/{urut:3}/{tahun}')
        ->and(NumberFormat::query()->value('name'))->toBe(NumberFormatSeeder::DEFAULT_NAME)
        ->and(DocumentType::query()->orderBy('sort_order')->pluck('code')->all())->toBe(array_keys(DocumentTypeSeeder::TYPES))
        ->and(DocumentType::query()->where('code', 'S')->value('name'))->toBe('Surat Dinas (diubah)')
        ->and(DocumentType::query()->distinct()->pluck('format_id')->all())->toBe([NumberFormat::query()->value('id')])
        // Data UJI hanya untuk environment local.
        ->and(Classification::query()->where('code', 'like', 'UJI%')->count())->toBe(0);
});

it('seeder lokal menambah klasifikasi UJI yang berlabel jelas', function () {
    $this->seed(PersuratanLocalSeeder::class);
    $this->seed(PersuratanLocalSeeder::class);

    expect(Classification::query()->orderBy('code')->get()->map(fn (Classification $c) => [$c->code, $c->level, str_starts_with($c->name, 'UJI - ')])->all())
        ->toBe([['UJI', 1, true], ['UJI.01', 2, true]]);
});
