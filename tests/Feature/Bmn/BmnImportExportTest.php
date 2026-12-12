<?php

use App\Modules\Bmn\Actions\ExportBmnReport;
use App\Modules\Bmn\Actions\ImportItems;
use App\Modules\Bmn\Actions\RecordRepair;
use App\Modules\Bmn\Actions\UpdateRepairStatus;
use App\Modules\Bmn\Data\RepairData;
use App\Modules\Bmn\Data\RepairProgressData;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Filament\Pages\BmnReports;
use App\Modules\Bmn\Filament\Resources\Items\Pages\ListItems;
use App\Modules\Bmn\Filament\Widgets\OverdueLoansWidget;
use App\Modules\Bmn\Models\Item;
use App\Shared\Files\XlsxWorkbook;
use App\Shared\Models\AppEvent;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

/*
| Impor data awal, laporan XLSX, label QR, dan widget jatuh tempo (S7, AC10).
*/

beforeEach(function () {
    seedBmn();
    Filament::setCurrentPanel('bmn');
    $this->operator = createBmnOperator();
});

/**
 * @return list<list<string>> baris lembar pertama
 */
function readBmnXlsx(string $contents): array
{
    $path = sys_get_temp_dir().'/hub-test-'.Str::uuid7().'.xlsx';
    file_put_contents($path, $contents);
    $reader = new Reader;
    $reader->open($path);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_map(fn (mixed $value): string => (string) $value, $row->toArray());
        }

        break;
    }

    $reader->close();
    unlink($path);

    return $rows;
}

function importCsv(string $csv, string $name = 'barang.csv'): array
{
    return app(ImportItems::class)(test()->operator, UploadedFile::fake()->createWithContent($name, $csv));
}

it('mengimpor barang dari CSV dengan titik koma', function () {
    $result = importCsv("nama;kategori;gedung;ruang;kode_unit;kondisi;kode_barang;nup;merek\n"
        ."Laptop staf;Laptop;Gedung Utama;Ruang TU;TU;baik;3.10.02.03.003;1;Merek A\n"
        ."\n"
        ."Printer lama;printer;gedung utama;gudang;rhl;Rusak ringan;;;\n");

    expect($result)->toBe(['imported' => 2, 'errors' => []]);

    $printer = Item::query()->where('name', 'Printer lama')->sole();

    expect($printer->condition)->toBe(ItemCondition::MinorDamage)
        ->and($printer->location_id)->toBe(locationId('Gudang'))
        ->and($printer->inventory_code)->toBe(Item::codeFor($printer->id))
        ->and(AppEvent::query()->where('event_type', 'bmn.item.imported')->value('metadata'))->toEqual(['rows' => 2]);
});

it('membatalkan seluruh impor dan melaporkan galat per baris', function () {
    $result = importCsv("nama,kategori,gedung,ruang,kode_unit,kode_barang,nup\n"
        ."Laptop A,Laptop,Gedung Utama,Ruang TU,TU,3.10.1,1\n"
        .",Laptop,Gedung Utama,Ruang TU,TU,,\n"
        ."Laptop C,Tablet,Gedung Utama,Ruang Rahasia,XX,,\n"
        ."Laptop D,Laptop,Gedung Utama,Ruang TU,TU,3.10.1,1\n");

    expect($result['imported'])->toBe(0)
        ->and(Item::query()->count())->toBe(0)
        ->and(implode("\n", $result['errors']))
        ->toContain('Baris 3:')
        ->toContain('Baris 4: kategori "Tablet"')
        ->toContain('Baris 4: lokasi "Gedung Utama / Ruang Rahasia"')
        ->toContain('Baris 4: kode unit "XX"')
        ->toContain('Baris 5: kode barang dan NUP sama dengan baris 2');
});

it('menolak berkas tanpa kolom wajib', function () {
    $result = importCsv("nama,kategori\nLaptop,Laptop\n");

    expect($result['imported'])->toBe(0)
        ->and($result['errors'][0])->toContain('gedung, ruang, kode_unit');
});

it('mengimpor barang dari XLSX lewat panel', function () {
    $xlsx = app(XlsxWorkbook::class)->write([[
        'name' => 'Barang',
        'headings' => ['Nama', 'Kategori', 'Gedung', 'Ruang', 'Kode unit', 'Tahun perolehan'],
        'rows' => [['Proyektor rapat', 'Proyektor', 'Gedung Utama', 'Ruang TU', 'PE', 2023]],
    ]]);

    $this->actingAs($this->operator);

    Livewire::test(ListItems::class)
        ->callAction('import', ['file' => UploadedFile::fake()->createWithContent('barang.xlsx', $xlsx)])
        ->assertHasNoActionErrors()
        ->assertNotified('1 barang diimpor.');

    expect(Item::query()->where('name', 'Proyektor rapat')->value('acquisition_year'))->toBe(2023);
});

it('menolak impor oleh pegawai biasa', function () {
    expect(fn () => app(ImportItems::class)(createUserWithRole('pegawai'), UploadedFile::fake()->createWithContent('a.csv', "nama\n")))
        ->toThrow(AuthorizationException::class);
});

it('mengekspor laporan barang per lokasi, per seksi, dipinjam, dan rusak', function () {
    $laptop = registerItem($this->operator);
    registerItem($this->operator, ['name' => 'Printer rusak', 'location_id' => locationId('Gudang'), 'condition' => 'rusak_berat']);
    borrowItem($this->operator, $laptop, createUserWithRole('pegawai', ['name' => 'Siti Peminjam']));

    $export = app(ExportBmnReport::class);

    $byLocation = readBmnXlsx($export($this->operator, 'by_location')['contents']);
    expect($byLocation[0][0])->toBe('Lokasi')
        ->and(array_column(array_slice($byLocation, 1), 0))->toBe(['Gedung Utama - Gudang', 'Gedung Utama - Ruang TU']);

    $byUnit = readBmnXlsx($export($this->operator, 'by_unit')['contents']);
    expect($byUnit[0][0])->toBe('Seksi')->and(count($byUnit))->toBe(3);

    $onLoan = readBmnXlsx($export($this->operator, 'on_loan')['contents']);
    expect($onLoan)->toHaveCount(2)
        ->and($onLoan[1][0])->toBe($laptop->inventory_code)
        ->and($onLoan[1][4])->toBe('Siti Peminjam')
        ->and($onLoan[1][7])->toBe('Tidak');

    $damaged = readBmnXlsx($export($this->operator, 'damaged')['contents']);
    expect($damaged)->toHaveCount(2)->and($damaged[1][1])->toBe('Printer rusak');

    expect(AppEvent::query()->where('event_type', 'bmn.report.exported')->count())->toBe(4);
});

it('mengekspor biaya perbaikan per tahun beserta jumlahnya', function () {
    foreach (['150000', '275000.50'] as $cost) {
        $item = registerItem($this->operator, ['name' => 'Laptop '.$cost]);
        $repair = app(RecordRepair::class)($this->operator, $item, RepairData::fromInput(['problem' => 'Baterai rusak']));
        app(UpdateRepairStatus::class)($this->operator, $repair, RepairProgressData::fromInput(['status' => 'selesai', 'cost' => $cost]));
    }

    $result = app(ExportBmnReport::class)($this->operator, 'repair_cost', (int) now()->year);
    $rows = readBmnXlsx($result['contents']);

    expect($result['rows'])->toBe(3)
        ->and(end($rows))->toBe(['Jumlah', '', '', '', '', '', '', '425000.5'])
        ->and(readBmnXlsx(app(ExportBmnReport::class)($this->operator, 'repair_cost', (int) now()->year - 1)['contents']))->toHaveCount(1);
});

it('mengunduh laporan dari halaman Laporan', function () {
    registerItem($this->operator);
    $this->actingAs($this->operator);

    Livewire::test(BmnReports::class)
        ->callAction('export_by_unit')
        ->assertFileDownloaded();
});

it('menolak laporan bagi pegawai biasa', function () {
    expect(fn () => app(ExportBmnReport::class)(createUserWithRole('pegawai'), 'by_unit'))
        ->toThrow(AuthorizationException::class);
});

it('mencetak label QR berisi kode inventaris dan URL label (AC10)', function () {
    $items = [registerItem($this->operator), registerItem($this->operator, ['name' => 'Proyektor aula'])];
    $ids = implode(',', array_map(fn (Item $item): string => $item->public_id, $items));

    $response = $this->actingAs($this->operator)->get(route('bmn.labels.print', ['items' => $ids]));

    $response->assertOk()
        ->assertSee($items[0]->inventory_code)
        ->assertSee('Proyektor aula')
        ->assertSee('data:image/svg+xml;base64,', false)
        ->assertSee('2 label');

    expect(AppEvent::query()->where('event_type', 'bmn.label.printed')->value('metadata'))->toEqual(['count' => 2]);

    $this->actingAs(createUserWithRole('pegawai'))->get(route('bmn.labels.print', ['items' => $ids]))->assertForbidden();
    $this->actingAs($this->operator)->get(route('bmn.labels.print'))->assertSessionHasErrors('items');
});

it('menampilkan pinjaman lewat jatuh tempo di widget dengan polling', function () {
    $late = borrowItem($this->operator, registerItem($this->operator), overrides: ['due_at' => now()->addDay()->toDateString()]);
    $onTime = borrowItem($this->operator, registerItem($this->operator, ['name' => 'Proyektor']), overrides: ['due_at' => now()->addDays(10)->toDateString()]);

    $this->travel(3)->days();
    $this->actingAs($this->operator);

    Livewire::test(OverdueLoansWidget::class)
        ->assertCanSeeTableRecords([$late])
        ->assertCanNotSeeTableRecords([$onTime])
        ->assertSeeHtml('wire:poll.60s');
});
