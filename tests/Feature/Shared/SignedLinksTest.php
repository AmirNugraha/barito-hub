<?php

use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Actions\Files\StoreUploadedFile;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use App\Shared\Support\SignedLink;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| ADR 0011: tautan unduh (/berkas, template, laporan bulanan) wajib bertanda
| tangan dan berbatas waktu. Tanda tangan tidak menggantikan Policy.
*/

beforeEach(function () {
    Storage::fake('local');
    seedReferenceData();
    config(['filesystems.signed_link_minutes' => 30]);
});

function publicLogo(): StoredFile
{
    return app(StoreUploadedFile::class)(UploadedFile::fake()->image('logo.png', 40, 40), FileCategory::IdentityLogo, null);
}

it('membentuk tautan relatif dengan masa berlaku dan tanda tangan', function () {
    $link = SignedLink::route('files.show', ['file' => 'abc']);

    expect($link)->toStartWith('/berkas/abc?expires=')
        ->toContain('&signature=');
});

it('memakai tautan yang sama dalam satu jendela waktu agar bisa di-cache', function () {
    $this->travelTo(now()->startOfHour()->addMinutes(1));
    $first = SignedLink::route('files.show', ['file' => 'abc']);

    $this->travel(20)->minutes();
    expect(SignedLink::route('files.show', ['file' => 'abc']))->toBe($first);

    $this->travel(15)->minutes();
    expect(SignedLink::route('files.show', ['file' => 'abc']))->not->toBe($first);
});

it('menyajikan berkas lewat tautan bertanda tangan', function () {
    $logo = publicLogo();

    $this->get($logo->url())->assertOk();
});

it('menolak tautan tanpa tanda tangan dengan halaman petunjuk', function () {
    $logo = publicLogo();

    $this->get('/berkas/'.$logo->id)
        ->assertForbidden()
        ->assertSee(__('errors.link_invalid.title'))
        ->assertSee(__('errors.link_invalid.body'));
});

it('menolak tautan yang diubah', function (Closure $tamper) {
    $logo = publicLogo();
    $other = publicLogo();

    $this->get($tamper($logo->url(), $logo, $other))->assertForbidden()->assertSee(__('errors.link_invalid.title'));
})->with([
    'berkas lain dengan tanda tangan sama' => [fn (string $url, StoredFile $logo, StoredFile $other) => str_replace($logo->id, $other->id, $url)],
    'masa berlaku diperpanjang' => [fn (string $url) => preg_replace('/expires=\d+/', 'expires=4102444800', $url)],
    'tanda tangan dipotong' => [fn (string $url) => substr($url, 0, -4)],
]);

it('menolak tautan yang sudah kedaluwarsa', function () {
    $logo = publicLogo();
    $url = $logo->url();

    $this->travel(SignedLink::ttlMinutes() * 2 + 1)->minutes();

    $this->get($url)->assertForbidden()->assertSee(__('errors.link_invalid.title'));
});

it('tetap memeriksa hak akses walau tautan bertanda tangan', function () {
    $owner = User::factory()->create();
    $restricted = app(StoreUploadedFile::class)(UploadedFile::fake()->createWithContent('pegawai.csv', "nama,email\nA,a@example.com\n"), FileCategory::EmployeeImport, $owner);

    $this->actingAs(User::factory()->create())->get($restricted->url())->assertForbidden();
    $this->actingAs($owner)->get($restricted->url())->assertOk();
    $this->actingAs(createAdministrator())->get($restricted->url())->assertOk();
});

it('menolak unduh template dan laporan tanpa tanda tangan', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator);
    $version = TemplateVersion::query()->where('template_id', $template->id)->sole();

    $this->actingAs($operator);

    $this->get('/persuratan/template/'.$template->public_id.'/unduh')->assertForbidden()->assertSee(__('errors.link_invalid.title'));
    $this->get('/persuratan/template/versi/'.$version->public_id.'/unduh')->assertForbidden();
    $this->get(signedRoute('persuratan.templates.download', ['template' => $template->public_id]))->assertOk();
});

it('mengarahkan tamu ke halaman masuk lebih dulu, lalu tautan masih bisa dipakai', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator);
    $url = signedRoute('persuratan.templates.download', ['template' => $template->public_id]);

    $this->get($url)->assertRedirect('/masuk');
    $this->actingAs($operator)->get($url)->assertOk();
});
