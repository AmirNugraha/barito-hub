<?php

use App\Modules\Bmn\Reports\ItemSource;
use App\Modules\Hub\Models\ClickLog;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Reports\ReportSources;
use App\Modules\Hub\Reports\ServiceUsageSource;
use App\Modules\Persuratan\Reports\LetterNumberSource;
use App\Shared\Data\ReportPeriod;
use App\Shared\Models\Unit;
use App\Shared\Support\UnitScope;

/*
| Sumber angka per seksi (kontrak UnitReportSource) untuk November 2026,
| dari seedLeaderReportData():
| - layanan: TU 5 diizinkan + 1 ditolak, RHL 3, tanpa unit 2 (Oktober: TU 7);
| - surat: TU 1 terpakai + 1 batal (Surat Dinas), RHL 1 (Nota Dinas);
| - BMN: TU 2 barang aktif, 1 dipinjam dan terlambat, 1 rusak ringan;
|   RHL 1 barang, 1 perbaikan selesai Rp450.000.
*/

beforeEach(function () {
    seedLeaderReportData();
    $this->period = new ReportPeriod(2026, 11);
    $this->tu = (int) Unit::query()->where('code', 'TU')->value('id');
    $this->rhl = (int) Unit::query()->where('code', 'RHL')->value('id');
});

it('mendaftarkan sumber dari ketiga modul secara berurutan', function () {
    expect(array_map(fn ($source) => $source->key(), app(ReportSources::class)->all()))->toBe(['layanan', 'surat', 'bmn'])
        ->and(app(ReportSources::class)->find('tidak-ada'))->toBeNull();
});

it('menghitung pemakaian layanan per seksi dan layanan', function () {
    $source = app(ServiceUsageSource::class);

    expect($source->rows($this->period, UnitScope::all()))->toBe([
        ['Subbagian Tata Usaha', 'Layanan contoh', 5, 1, 6],
        ['Seksi Rehabilitasi Hutan dan Lahan', 'Layanan contoh', 3, 0, 3],
        [__('reports.no_unit'), 'Layanan contoh', 2, 0, 2],
    ])
        ->and($source->rows($this->period, UnitScope::units($this->rhl)))->toBe([
            ['Seksi Rehabilitasi Hutan dan Lahan', 'Layanan contoh', 3, 0, 3],
        ])
        ->and($source->monthlyTotals($this->period, 3, UnitScope::all()))->toBe(['2026-09' => 0, '2026-10' => 7, '2026-11' => 11])
        ->and($source->monthlyTotals($this->period, 2, UnitScope::units($this->rhl)))->toBe(['2026-10' => 0, '2026-11' => 3]);
});

it('menambahkan klik hari ini dari log mentah untuk bulan berjalan', function () {
    $source = app(ServiceUsageSource::class);
    $service = Service::query()->where('name', 'Layanan contoh')->sole();
    $user = createUserWithRole('pegawai', ['unit_id' => $this->rhl]);

    ClickLog::query()->create([
        'service_id' => $service->id, 'application_id' => $service->applications()->value('id'), 'user_id' => $user->id,
        'source' => 'web', 'result' => 'allowed', 'ip_hash' => str_repeat('a', 64), 'clicked_at' => now(),
    ]);

    expect($source->rows(ReportPeriod::current(), UnitScope::units($this->rhl)))->toBe([
        ['Seksi Rehabilitasi Hutan dan Lahan', 'Layanan contoh', 1, 0, 1],
    ])
        ->and($source->rows(ReportPeriod::current(), UnitScope::units($this->tu)))->toBe([]);
});

it('menghitung nomor surat per seksi dan jenis naskah, dengan nomor batal terpisah', function () {
    $source = app(LetterNumberSource::class);

    expect($source->rows($this->period, UnitScope::all()))->toBe([
        ['Subbagian Tata Usaha', 'S - Surat Dinas', 1, 1],
        ['Seksi Rehabilitasi Hutan dan Lahan', 'ND - Nota Dinas', 1, 0],
    ])
        ->and($source->rows($this->period, UnitScope::units($this->tu)))->toBe([
            ['Subbagian Tata Usaha', 'S - Surat Dinas', 1, 1],
        ])
        ->and($source->monthlyTotals(new ReportPeriod(2026, 12), 2, UnitScope::all()))->toBe(['2026-11' => 2, '2026-12' => 1])
        ->and($source->monthlyTotals(new ReportPeriod(2026, 12), 2, UnitScope::units($this->rhl)))->toBe(['2026-11' => 1, '2026-12' => 0]);
});

it('menghitung BMN per seksi: posisi barang saat ini dan biaya perbaikan menurut periode', function () {
    $source = app(ItemSource::class);

    expect($source->rows($this->period, UnitScope::all()))->toBe([
        ['Subbagian Tata Usaha', 2, 1, 1, 1, 0, 0, 0, 0],
        ['Seksi Rehabilitasi Hutan dan Lahan', 1, 0, 0, 0, 0, 0, 1, 450000.0],
    ])
        ->and($source->rows(new ReportPeriod(2026, 10), UnitScope::units($this->rhl)))->toBe([
            ['Seksi Rehabilitasi Hutan dan Lahan', 1, 0, 0, 0, 0, 0, 0, 0],
        ])
        ->and($source->monthlyTotals($this->period, 2, UnitScope::all()))->toBe(['2026-10' => 0, '2026-11' => 450000.0])
        ->and($source->monthlyTotals($this->period, 1, UnitScope::units($this->tu)))->toBe(['2026-11' => 0]);
});

it('tidak mengembalikan data apa pun untuk cakupan kosong', function () {
    foreach (app(ReportSources::class)->all() as $source) {
        expect($source->rows($this->period, UnitScope::none()))->toBe([])
            ->and(array_sum($source->monthlyTotals($this->period, 3, UnitScope::none())))->toEqual(0);
    }
});
