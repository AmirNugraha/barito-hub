<?php

use App\Modules\Persuratan\Actions\Templates\UploadTemplateVersion;
use App\Modules\Persuratan\Filament\Pages\TemplateLibrary;
use App\Modules\Persuratan\Filament\Resources\Templates\Pages\CreateTemplate;
use App\Modules\Persuratan\Filament\Resources\Templates\Pages\EditTemplate;
use App\Modules\Persuratan\Filament\Resources\Templates\RelationManagers\VersionsRelationManager;
use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateCategory;
use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use App\Shared\Support\PublicId;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Pustaka template (AC09): pegawai melihat dan mengunduh hanya versi aktif;
| operator mengunggah versi baru dan memilih versi aktif.
*/

beforeEach(function () {
    Storage::fake('local');
    seedPersuratan();
    Filament::setCurrentPanel('persuratan');
});

function templateVersion(Template $template, int $version): TemplateVersion
{
    return $template->versions()->where('version', $version)->sole();
}

it('membuat template beserta versi pertamanya lewat panel', function () {
    $operator = createLetterOperator();
    $this->actingAs($operator);
    $category = TemplateCategory::query()->create(['name' => 'Nota dinas']);

    Livewire::test(CreateTemplate::class)
        ->fillForm([
            'category_id' => $category->id,
            'title' => 'Nota dinas internal',
            'description' => 'Format nota dinas antarseksi',
            'is_active' => true,
            'file' => fakeDocx('nota.docx'),
            'notes' => 'Versi awal',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $template = Template::query()->where('title', 'Nota dinas internal')->sole();
    $version = templateVersion($template, 1);

    expect($template->current_version_id)->toBe($version->id)
        ->and($version->notes)->toBe('Versi awal')
        ->and($version->uploaded_by)->toBe($operator->id)
        ->and($version->file->category)->toBe(FileCategory::LetterTemplate)
        ->and($version->file->fileable_id)->toBe($version->id)
        ->and(AppEvent::query()->where('event_type', 'surat.template.created')->count())->toBe(1)
        ->and(AppEvent::query()->where('event_type', 'surat.template.version_uploaded')->value('metadata'))->toMatchArray(['version' => 1]);
});

it('menolak berkas yang bukan DOCX', function () {
    $this->actingAs(createLetterOperator());
    $category = TemplateCategory::query()->create(['name' => 'Nota dinas']);

    Livewire::test(CreateTemplate::class)
        ->fillForm([
            'category_id' => $category->id,
            'title' => 'Palsu',
            'is_active' => true,
            'file' => UploadedFile::fake()->createWithContent('palsu.docx', '<html>bukan docx</html>'),
        ])
        ->call('create')
        ->assertHasFormErrors(['file']);

    expect(Template::query()->count())->toBe(0);
});

it('mengunggah versi baru dan mengaktifkan versi lama lewat riwayat versi', function () {
    $operator = createLetterOperator();
    $this->actingAs($operator);
    $template = createTemplate($operator);

    $relation = Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $template, 'pageClass' => EditTemplate::class]);

    $relation->callAction(TestAction::make('uploadVersion')->table(), ['file' => fakeDocx('v2.docx'), 'notes' => 'Perbaikan kop'])
        ->assertHasNoActionErrors();

    $template->refresh();
    expect($template->current_version_id)->toBe(templateVersion($template, 2)->id);

    $relation->callAction(TestAction::make('activate')->table(templateVersion($template, 1)));

    expect($template->refresh()->current_version_id)->toBe(templateVersion($template, 1)->id)
        ->and(AppEvent::query()->where('event_type', 'surat.template.version_activated')->count())->toBe(1);
});

it('menampilkan di pustaka hanya template aktif yang punya versi aktif', function () {
    $operator = createLetterOperator();
    $published = createTemplate($operator, ['title' => 'Surat tugas']);
    $inactive = createTemplate($operator, ['title' => 'Template lama', 'is_active' => false]);

    $this->actingAs(createUserWithRole('pegawai'));

    Livewire::test(TemplateLibrary::class)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$inactive]);
});

it('mengizinkan pegawai mengunduh versi aktif dan mencatatnya', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator, [], fakeDocx('surat.docx', 'Versi satu'));
    $employee = createUserWithRole('pegawai');

    $response = $this->actingAs($employee)->get(signedRoute('persuratan.templates.download', ['template' => $template->public_id]));

    $response->assertOk()->assertHeader('Cache-Control');
    expect($response->streamedContent())->toBe(Storage::disk('local')->get(templateVersion($template, 1)->file->path));

    $event = AppEvent::query()->where('event_type', 'surat.template.downloaded')->sole();
    expect($event->actor_id)->toBe($employee->id)
        ->and($event->metadata)->toEqual(['template_id' => $template->id, 'version' => 1]);
});

it('menolak pegawai mengunduh versi lama atau template nonaktif', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator);
    app(UploadTemplateVersion::class)($operator, $template, fakeDocx('v2.docx'));
    $template->refresh();
    $inactive = createTemplate($operator, ['title' => 'Nonaktif', 'is_active' => false]);

    $this->actingAs(createUserWithRole('pegawai'));

    $this->get(signedRoute('persuratan.template-versions.download', ['version' => templateVersion($template, 1)->public_id]))->assertForbidden();
    $this->get(signedRoute('persuratan.template-versions.download', ['version' => templateVersion($template, 2)->public_id]))->assertOk();
    $this->get(signedRoute('persuratan.templates.download', ['template' => $inactive->public_id]))->assertForbidden();
    $this->get(signedRoute('persuratan.templates.download', ['template' => PublicId::generate()]))->assertNotFound();
});

it('mengizinkan operator dengan TOTP mengunduh versi lama, tetapi tidak tanpa TOTP', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator);
    app(UploadTemplateVersion::class)($operator, $template, fakeDocx('v2.docx'));
    $old = templateVersion($template, 1);

    $this->actingAs($operator)->get(signedRoute('persuratan.template-versions.download', ['version' => $old->public_id]))->assertOk();

    $withoutTotp = User::factory()->withRole(User::ROLE_LETTER_OPERATOR)->create();
    $this->actingAs($withoutTotp)->get(signedRoute('persuratan.template-versions.download', ['version' => $old->public_id]))->assertForbidden();
});

it('tidak menyajikan berkas template lewat rute berkas umum', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator);
    $file = templateVersion($template, 1)->file;

    $this->actingAs($operator)->get(signedRoute('files.show', ['file' => $file->id]))->assertForbidden();
    $this->actingAs(createAdministrator())->get(signedRoute('files.show', ['file' => $file->id]))->assertForbidden();
});

it('mewajibkan login untuk unduh template', function () {
    $template = createTemplate(createLetterOperator());

    $this->get(signedRoute('persuratan.templates.download', ['template' => $template->public_id]))->assertRedirect('/masuk');
});
