<?php

use App\Modules\Persuratan\Filament\Resources\Classifications\Pages\ManageClassifications;
use App\Modules\Persuratan\Filament\Resources\DocumentTypes\Pages\ManageDocumentTypes;
use App\Modules\Persuratan\Filament\Resources\NumberFormats\Pages\ManageNumberFormats;
use App\Modules\Persuratan\Filament\Resources\TemplateCategories\Pages\ManageTemplateCategories;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\NumberFormat;
use App\Modules\Persuratan\Models\TemplateCategory;
use App\Shared\Models\AppEvent;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Data rujukan Persuratan (S5): kategori template, klasifikasi arsip, format
| nomor, dan jenis naskah. Semua disimpan lewat SaveReferenceData.
*/

beforeEach(function () {
    seedPersuratan();
    Filament::setCurrentPanel('persuratan');
    $this->actingAs(createLetterOperator());
});

it('menolak pola nomor yang tidak sah dan menyimpan pola yang sah', function () {
    Livewire::test(ManageNumberFormats::class)
        ->callAction('create', ['name' => 'Tanpa urut', 'pattern' => '{jenis}/{tahun}', 'is_default' => false, 'is_active' => true])
        ->assertHasActionErrors(['pattern']);

    Livewire::test(ManageNumberFormats::class)
        ->callAction('create', ['name' => 'Format seksi', 'pattern' => '{jenis}.{urut:3}/{unit}/{tahun}', 'is_default' => true, 'is_active' => true])
        ->assertHasNoActionErrors();

    $format = NumberFormat::query()->where('name', 'Format seksi')->sole();

    expect($format->is_default)->toBeTrue()
        ->and(NumberFormat::query()->where('is_default', true)->count())->toBe(1)
        ->and(AppEvent::query()->where('event_type', 'surat.reference.saved')->latest('id')->value('metadata'))
        ->toMatchArray(['kind' => 'number_format', 'created' => true]);
});

it('menurunkan tingkat dan induk klasifikasi dari kodenya', function () {
    Livewire::test(ManageClassifications::class)
        ->callAction('create', ['code' => 'keu.02', 'name' => 'Perbendaharaan', 'is_active' => true])
        ->assertHasNoActionErrors();

    $item = Classification::query()->where('code', 'KEU.02')->sole();

    expect($item->level)->toBe(2)
        ->and($item->parent_id)->toBe(Classification::query()->where('code', 'KEU')->value('id'));
});

it('menolak klasifikasi yang induknya belum ada', function () {
    Livewire::test(ManageClassifications::class)
        ->callAction('create', ['code' => 'UM.01', 'name' => 'Ketatausahaan', 'is_active' => true])
        ->assertHasActionErrors(['code']);

    expect(Classification::query()->where('code', 'UM.01')->exists())->toBeFalse();
});

it('mengimpor klasifikasi dari CSV lewat panel', function () {
    Storage::fake('local');
    $csv = UploadedFile::fake()->createWithContent('klasifikasi.csv', "kode,nama\nPR,Perencanaan\nPR.01,Program\n");

    Livewire::test(ManageClassifications::class)
        ->callAction('importCsv', ['file' => $csv])
        ->assertHasNoActionErrors();

    expect(Classification::query()->where('code', 'PR.01')->value('level'))->toBe(2)
        ->and(AppEvent::query()->where('event_type', 'surat.classification.imported')->value('metadata'))->toEqual(['imported' => 2]);
});

it('menyeragamkan kode jenis naskah dan menolak kode ganda', function () {
    $formatId = NumberFormat::query()->value('id');

    Livewire::test(ManageDocumentTypes::class)
        ->callAction('create', ['code' => 'spt', 'name' => 'Surat Perintah', 'format_id' => $formatId, 'sort_order' => 3, 'is_active' => true])
        ->assertHasNoActionErrors();

    expect(DocumentType::query()->where('code', 'SPT')->value('name'))->toBe('Surat Perintah');

    Livewire::test(ManageDocumentTypes::class)
        ->callAction('create', ['code' => 'SPT', 'name' => 'Ganda', 'format_id' => $formatId, 'sort_order' => 4, 'is_active' => true])
        ->assertHasActionErrors(['code']);
});

it('mengubah jenis naskah dan mencatat kolom yang berubah', function () {
    $type = DocumentType::query()->where('code', 'ND')->sole();

    Livewire::test(ManageDocumentTypes::class)
        ->callAction(TestAction::make('edit')->table($type), ['code' => 'ND', 'name' => 'Nota Dinas Internal', 'format_id' => $type->format_id, 'sort_order' => $type->sort_order, 'is_active' => true])
        ->assertHasNoActionErrors();

    expect($type->refresh()->name)->toBe('Nota Dinas Internal')
        ->and(AppEvent::query()->where('event_type', 'surat.reference.saved')->latest('id')->value('metadata'))
        ->toEqual(['kind' => 'document_type', 'created' => false, 'changed_fields' => ['name']]);
});

it('hanya menghapus kategori template yang belum dipakai', function () {
    Storage::fake('local');
    $empty = TemplateCategory::query()->create(['name' => 'Kosong']);
    $used = createTemplate(createLetterOperator())->category;

    Livewire::test(ManageTemplateCategories::class)
        ->assertActionHidden(TestAction::make('delete')->table($used))
        ->callAction(TestAction::make('delete')->table($empty));

    expect(TemplateCategory::query()->whereKey($empty->id)->exists())->toBeFalse()
        ->and(TemplateCategory::query()->whereKey($used->id)->exists())->toBeTrue();
});
