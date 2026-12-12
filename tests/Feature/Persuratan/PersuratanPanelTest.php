<?php

use App\Modules\Persuratan\Filament\Pages\TemplateLibrary;
use App\Modules\Persuratan\Filament\Resources\Classifications\ClassificationResource;
use App\Modules\Persuratan\Filament\Resources\DocumentTypes\DocumentTypeResource;
use App\Modules\Persuratan\Filament\Resources\NumberFormats\NumberFormatResource;
use App\Modules\Persuratan\Filament\Resources\OutgoingLetters\OutgoingLetterResource;
use App\Modules\Persuratan\Filament\Resources\TemplateCategories\TemplateCategoryResource;
use App\Modules\Persuratan\Filament\Resources\Templates\TemplateResource;
use App\Shared\Models\User;
use Filament\Facades\Filament;

/*
| Panel /persuratan (S5, AC09): pustaka template untuk semua pegawai aktif;
| register, template, dan data rujukan hanya untuk Operator Persuratan yang
| sudah mengaktifkan TOTP.
*/

beforeEach(function () {
    seedPersuratan();
    Filament::setCurrentPanel('persuratan');
});

/**
 * @return list<string>
 */
function operatorOnlyUrls(): array
{
    return [
        OutgoingLetterResource::getUrl('index'),
        TemplateResource::getUrl('index'),
        TemplateResource::getUrl('create'),
        TemplateCategoryResource::getUrl('index'),
        ClassificationResource::getUrl('index'),
        NumberFormatResource::getUrl('index'),
        DocumentTypeResource::getUrl('index'),
    ];
}

it('mengarahkan tamu ke halaman /masuk', function () {
    $this->get('/persuratan')->assertRedirect('/masuk');
    $this->get(TemplateLibrary::getUrl())->assertRedirect('/masuk');
});

it('membuka pustaka template untuk pegawai tanpa TOTP dan menutup menu operator', function () {
    $this->actingAs(createUserWithRole('pegawai'));

    $this->get('/persuratan')->assertRedirect(TemplateLibrary::getUrl());
    $this->get(TemplateLibrary::getUrl())->assertOk()->assertSee('Pustaka template surat');

    foreach (operatorOnlyUrls() as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('menolak pegawai nonaktif', function () {
    $this->actingAs(createUserWithRole('pegawai', ['is_active' => false]));

    $this->get(TemplateLibrary::getUrl())->assertForbidden();
});

it('mewajibkan TOTP bagi Operator Persuratan', function () {
    $operator = User::factory()->withRole(User::ROLE_LETTER_OPERATOR)->create();

    $this->actingAs($operator)
        ->get(OutgoingLetterResource::getUrl('index'))
        ->assertRedirect('/persuratan/multi-factor-authentication/set-up');
    $this->actingAs($operator)->get('/persuratan/multi-factor-authentication/set-up')->assertOk();
});

it('membuka semua menu untuk Operator Persuratan dengan TOTP', function () {
    $this->actingAs(createLetterOperator());

    $this->get(TemplateLibrary::getUrl())->assertOk();

    foreach (operatorOnlyUrls() as $url) {
        $this->get($url)->assertOk();
    }
});

it('menutup menu operator bagi peran lain', function (string $role) {
    $this->actingAs(createUserWithRole($role));

    $this->get(TemplateLibrary::getUrl())->assertOk();
    $this->get(OutgoingLetterResource::getUrl('index'))->assertForbidden();
    $this->get(TemplateResource::getUrl('index'))->assertForbidden();
})->with([User::ROLE_ADMINISTRATOR, User::ROLE_SERVICE_OPERATOR, User::ROLE_BMN_OPERATOR, User::ROLE_LEADER]);
