<?php

use App\Modules\Hub\Actions\Settings\UpdateGroupSettings;
use App\Modules\Hub\Filament\Pages\Settings;
use App\Modules\Hub\Settings\DataSettings;
use App\Modules\Hub\Settings\IdentitySettings;
use App\Shared\Actions\Files\StoreUploadedFile;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\AppEvent;
use App\Shared\Models\StoredFile;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| Identitas instansi dan kebijakan privasi (S3, UU 27/2022): logo diunggah
| lewat Pengaturan > Identitas, tampil di halaman publik, dan /tentang#privasi
| memuat setiap bagian wajib dengan angka masa simpan dari Pengaturan.
*/

beforeEach(function () {
    Storage::fake('local');
});

function identityInput(array $overrides = []): array
{
    return [
        'institution_name' => 'BPDAS Barito',
        'footer_text' => null,
        'privacy_url' => null,
        'support_contact' => null,
        'privacy_updated_at' => '2026-12-11',
        'logo_file_id' => null,
        ...$overrides,
    ];
}

it('mengunggah logo lewat Pengaturan > Identitas', function () {
    $this->actingAs(createAdministrator());
    $undo = Repeater::fake();

    Livewire::test(Settings::class)
        ->fillForm(['logo_file_id' => UploadedFile::fake()->image('logo.png', 64, 64)])
        ->call('save')
        ->assertHasNoFormErrors();
    $undo();

    $logo = StoredFile::query()->sole();

    expect(app(IdentitySettings::class)->logo_file_id)->toBe($logo->id)
        ->and($logo->category)->toBe(FileCategory::IdentityLogo);

    Storage::disk('local')->assertExists($logo->path);
});

it('menolak logo palsu lewat form Pengaturan', function () {
    $this->actingAs(createAdministrator());
    $undo = Repeater::fake();

    Livewire::test(Settings::class)
        ->fillForm(['logo_file_id' => UploadedFile::fake()->createWithContent('logo.png', '<html><script>alert(1)</script></html>')])
        ->call('save')
        ->assertHasFormErrors(['logo_file_id']);
    $undo();

    expect(StoredFile::query()->count())->toBe(0)
        ->and(app(IdentitySettings::class)->logo_file_id)->toBeNull();
});

it('menghapus logo lama saat logo diganti', function () {
    $admin = createAdministrator();
    $store = app(StoreUploadedFile::class);
    $old = $store(UploadedFile::fake()->image('lama.png', 10, 10), FileCategory::IdentityLogo, $admin);
    $new = $store(UploadedFile::fake()->image('baru.png', 10, 10), FileCategory::IdentityLogo, $admin);

    app(UpdateGroupSettings::class)($admin, 'identity', identityInput(['logo_file_id' => $old->id]));
    app(UpdateGroupSettings::class)($admin, 'identity', identityInput(['logo_file_id' => $new->id]));

    expect(app(IdentitySettings::class)->logo_file_id)->toBe($new->id)
        ->and(StoredFile::query()->pluck('id')->all())->toBe([$new->id])
        ->and(AppEvent::query()->where('event_type', 'file.deleted')->count())->toBe(1);

    Storage::disk('local')->assertMissing($old->path);
});

it('menolak id logo yang bukan berkas logo', function () {
    $admin = createAdministrator();
    $csv = app(StoreUploadedFile::class)(
        UploadedFile::fake()->createWithContent('a.csv', "nama\nA\n"),
        FileCategory::EmployeeImport,
        $admin,
    );

    app(UpdateGroupSettings::class)($admin, 'identity', identityInput(['logo_file_id' => $csv->id]));
})->throws(ValidationException::class);

it('menampilkan logo, nama instansi, teks kaki, dan tautan privasi di halaman publik', function () {
    $admin = createAdministrator();
    $logo = app(StoreUploadedFile::class)(UploadedFile::fake()->image('logo.png', 10, 10), FileCategory::IdentityLogo, $admin);

    app(UpdateGroupSettings::class)($admin, 'identity', identityInput([
        'institution_name' => 'Balai Uji',
        'footer_text' => 'Teks kaki khusus',
        'logo_file_id' => $logo->id,
    ]));
    auth()->logout();

    $this->get('/')
        ->assertOk()
        ->assertSee('src="'.e(signedRoute('files.show', ['file' => $logo->id])).'"', false)
        ->assertSee('Balai Uji')
        ->assertSee('Teks kaki khusus')
        ->assertSee('href="'.route('about').'#privasi"', false);

    $this->get('/masuk')->assertOk()->assertSee(__('privacy.link'))->assertSee(route('about').'#privasi', false);
});

it('memakai tautan privasi dari Pengaturan bila diisi', function () {
    $admin = createAdministrator();
    app(UpdateGroupSettings::class)($admin, 'identity', identityInput(['privacy_url' => 'https://bpdasbarito.or.id/privasi']));
    auth()->logout();

    $this->get('/')->assertSee('href="https://bpdasbarito.or.id/privasi"', false);
});

it('/tentang memuat setiap bagian kebijakan privasi wajib', function () {
    $response = $this->get('/tentang')->assertOk()->assertSee('id="privasi"', false);

    foreach (['title', 'controller_title', 'data_title', 'purpose_title', 'location_title', 'retention_title', 'security_title', 'rights_title', 'breach_title', 'contact_title'] as $key) {
        $response->assertSee(__('privacy.'.$key));
    }

    $response->assertSee('3 × 24 jam')
        ->assertSee('Berlaku sejak 11 Desember 2026')
        ->assertSee(__('privacy.contact_fallback', ['institution' => 'BPDAS Barito']));
});

it('angka masa simpan dan kontak di /tentang mengikuti Pengaturan', function () {
    $data = app(DataSettings::class);
    $data->click_log_retention_months = 6;
    $data->login_log_retention_months = 9;
    $data->event_retention_months = 24;
    $data->save();

    $identity = app(IdentitySettings::class);
    $identity->support_contact = 'Staf IT, it@bpdasbarito.or.id';
    $identity->save();

    $this->get('/tentang')
        ->assertSee('Catatan klik disimpan 6 bulan.')
        ->assertSee('Catatan login disimpan 9 bulan.')
        ->assertSee('Catatan kejadian (audit) disimpan 24 bulan.')
        ->assertSee('disimpan 30 hari')
        ->assertSee('Staf IT, it@bpdasbarito.or.id');
});

it('halaman /tentang tidak memuat sumber dari luar', function () {
    $html = $this->get('/tentang')->getContent();

    preg_match_all('/(?:src|href)="(https?:)?\/\/([^"\/]+)/', (string) $html, $matches);

    expect(array_unique(array_filter($matches[2], fn (string $host) => $host !== parse_url((string) config('app.url'), PHP_URL_HOST))))->toBe([]);
});

it('menampilkan logo instansi sebagai brand panel /admin', function () {
    $admin = createAdministrator();
    $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('/berkas/', false);

    $logo = app(StoreUploadedFile::class)(UploadedFile::fake()->image('logo.png', 10, 10), FileCategory::IdentityLogo, $admin);
    app(UpdateGroupSettings::class)($admin, 'identity', identityInput(['logo_file_id' => $logo->id]));

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('src="'.e(signedRoute('files.show', ['file' => $logo->id])).'"', false)
        ->assertSee(__('hub.brand'));
});
