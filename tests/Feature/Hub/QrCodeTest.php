<?php

use App\Modules\Hub\Catalog\QrCodeLinks;
use App\Modules\Hub\Filament\Pages\HomeQrCode;
use App\Modules\Hub\Filament\Resources\Services\Pages\ListServices;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\QrCodeGenerator;
use App\Shared\Models\AppEvent;
use chillerlan\QRCode\QRCode;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');
});

function decodeQr(string $png): string
{
    return (string) (new QRCode)->readFromBlob($png);
}

it('menghasilkan QR PNG yang terbaca dan berisi ?src=qr (AC08)', function () {
    Service::factory()->create(['slug' => 'kepegawaian']);
    $generator = app(QrCodeGenerator::class);

    $home = decodeQr($generator->png(QrCodeLinks::home()));
    $service = decodeQr($generator->png(QrCodeLinks::service('kepegawaian')));

    expect($home)->toBe(route('home', ['src' => 'qr']))
        ->and($home)->toContain('?src=qr')
        ->and($service)->toBe(route('services.show', ['slug' => 'kepegawaian', 'src' => 'qr']))
        ->and($service)->toContain('/layanan/kepegawaian?src=qr');
});

it('menghasilkan QR SVG yang valid (AC08)', function () {
    $svg = app(QrCodeGenerator::class)->svg(QrCodeLinks::home());

    $xml = simplexml_load_string($svg);

    expect($xml)->not->toBeFalse()
        ->and($xml->getName())->toBe('svg');
});

it('mengunduh QR PNG dan SVG layanan dari panel (AC08)', function (string $format, string $mime) {
    $this->actingAs(createAdministrator());
    $service = Service::factory()->create(['slug' => 'bmn']);

    Livewire::test(ListServices::class)
        ->callTableAction('qr_'.$format, $service)
        ->assertFileDownloaded('qr-bmn.'.$format, contentType: $mime);
})->with([
    'png' => ['png', 'image/png'],
    'svg' => ['svg', 'image/svg+xml'],
]);

it('mengunduh QR beranda dari halaman QR code (AC08)', function (string $format) {
    $this->actingAs(createAdministrator());

    $this->get(HomeQrCode::getUrl())->assertOk()->assertSee('?src=qr');

    Livewire::test(HomeQrCode::class)
        ->callAction('download_'.$format)
        ->assertFileDownloaded('qr-beranda.'.$format);
})->with(['png', 'svg']);

it('mencatat kunjungan dari QR dengan sumber qr (AC08)', function () {
    Service::factory()->create(['slug' => 'keuangan']);

    $this->get('/?src=qr')->assertOk();
    $this->get('/layanan/keuangan?src=qr')->assertOk();

    expect(AppEvent::query()->where('event_type', 'catalog.viewed')->sole()->metadata['source'])->toBe('qr')
        ->and(AppEvent::query()->where('event_type', 'service.viewed')->sole()->metadata['source'])->toBe('qr');
});

it('mengingat sumber kunjungan di sesi untuk halaman berikutnya', function () {
    Service::factory()->create(['slug' => 'keuangan']);

    $this->get('/?src=wordpress')->assertSessionHas('hub.visit_source', 'wordpress');
    $this->get('/layanan/keuangan')->assertOk();

    expect(AppEvent::query()->where('event_type', 'service.viewed')->sole()->metadata['source'])->toBe('wordpress');
});

it('mengabaikan nilai src yang tidak dikenal', function () {
    $this->get('/?src=<script>')->assertOk();

    expect(AppEvent::query()->where('event_type', 'catalog.viewed')->sole()->metadata['source'])->toBe('direct');
});
