<?php

use App\Modules\Hub\Actions\Services\UpdateService;
use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Catalog\CatalogRepository;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Livewire\Home;
use App\Modules\Hub\Models\Announcement;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Models\Tag;
use App\Shared\Models\AppEvent;
use Livewire\Livewire;

beforeEach(function () {
    seedReferenceData();
});

it('menampilkan hanya layanan aktif berurutan sort_order (AC01)', function () {
    Service::factory()->create(['name' => 'Layanan Ketiga', 'sort_order' => 3]);
    Service::factory()->create(['name' => 'Layanan Pertama', 'sort_order' => 1]);
    Service::factory()->inactive()->create(['name' => 'Layanan Nonaktif', 'sort_order' => 2]);
    Service::factory()->create(['name' => 'Layanan Terhapus', 'sort_order' => 4])->delete();

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['Layanan Pertama', 'Layanan Ketiga'])
        ->assertDontSee('Layanan Nonaktif')
        ->assertDontSee('Layanan Terhapus');
});

it('mencari layanan menurut nama, aplikasi, deskripsi, dan tag (AC01)', function (string $term) {
    $target = Service::factory()->create([
        'name' => 'Kepegawaian',
        'short_description' => 'Cuti dan kenaikan pangkat',
    ]);
    Application::factory()->for($target)->create(['name' => 'SIASN BKN']);
    $target->tags()->attach(Tag::query()->create(['name' => 'Absensi']));
    Service::factory()->create(['name' => 'Pengadaan', 'short_description' => 'Barang dan jasa']);

    Livewire::test(Home::class)
        ->set('search', $term)
        ->assertSee('Kepegawaian')
        ->assertDontSee('Pengadaan');
})->with([
    'nama' => 'kepeg',
    'aplikasi' => 'siasn',
    'deskripsi' => 'pangkat',
    'tag' => 'absensi',
]);

it('menampilkan pesan bila pencarian tidak menemukan apa pun', function () {
    Service::factory()->create(['name' => 'Keuangan']);

    Livewire::test(Home::class)
        ->set('search', 'tidak-ada-yang-cocok')
        ->assertDontSee('Keuangan')
        ->assertSee(__('catalog.no_results', ['term' => 'tidak-ada-yang-cocok']));
});

it('tidak pernah mencetak URL aplikasi di HTML katalog (AC01)', function () {
    $login = Service::factory()->create(['slug' => 'wajib-login']);
    $office = Service::factory()->officeOnly()->create(['slug' => 'khusus-kantor']);
    $public = Service::factory()->public()->create(['slug' => 'publik']);

    $apps = [
        Application::factory()->for($login)->create(['url' => 'https://rahasia-login.example.test/masuk']),
        Application::factory()->for($login)->create(['url' => 'https://rahasia-login-2.example.test']),
        Application::factory()->for($office)->create(['url' => 'http://10.0.0.5/simpeg']),
        Application::factory()->for($public)->create(['url' => 'https://publik.example.test']),
    ];

    $pages = [
        $this->get('/')->assertOk()->getContent(),
        $this->get('/?q=aplikasi')->assertOk()->getContent(),
        $this->get('/layanan/wajib-login')->assertOk()->getContent(),
        $this->get('/layanan/khusus-kantor')->assertOk()->getContent(),
        $this->get('/layanan/publik')->assertOk()->getContent(),
    ];

    foreach ($pages as $html) {
        foreach ($apps as $app) {
            expect($html)->not->toContain($app->url)
                ->and($html)->not->toContain(parse_url($app->url, PHP_URL_HOST));
        }
    }

    expect($pages[2])->toContain(route('go', $apps[0]->slug));
});

it('menandai layanan wajib login dan khusus kantor di kartu', function () {
    Service::factory()->officeOnly()->create(['name' => 'Simpeg Kantor']);

    $this->get('/')
        ->assertOk()
        ->assertSee(__('catalog.requires_login'))
        ->assertSee(__('catalog.office_only'));
});

it('mengarahkan kartu berisi satu aplikasi langsung ke /go dan membuka tab baru', function () {
    $service = Service::factory()->create();
    $app = Application::factory()->for($service)->create();

    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('go', $app->slug).'" target="_blank" rel="noopener noreferrer"', false);
});

it('menampilkan pengumuman umum yang sedang berlaku saja', function () {
    Announcement::factory()->create(['title' => 'Pemeliharaan server', 'service_id' => null]);
    Announcement::factory()->create(['title' => 'Sudah lewat', 'service_id' => null, 'ends_at' => now()->subDay()]);
    Announcement::factory()->create(['title' => 'Belum mulai', 'service_id' => null, 'starts_at' => now()->addDay()]);
    Announcement::factory()->create(['title' => 'Nonaktif', 'service_id' => null, 'is_active' => false]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Pemeliharaan server')
        ->assertDontSee('Sudah lewat')
        ->assertDontSee('Belum mulai')
        ->assertDontSee('Nonaktif');
});

it('menampilkan halaman layanan lengkap dengan tombol Buka', function () {
    $service = Service::factory()->create([
        'slug' => 'keuangan',
        'contact_name' => 'Bendahara',
        'service_hours' => 'Senin-Jumat 08.00-16.00 WITA',
    ]);
    $app = Application::factory()->for($service)->create(['name' => 'SAKTI']);
    Announcement::factory()->for($service)->create(['title' => 'Batas SPJ']);

    $this->get('/layanan/keuangan')
        ->assertOk()
        ->assertSee($service->name)
        ->assertSee('Bendahara')
        ->assertSee('Senin-Jumat 08.00-16.00 WITA')
        ->assertSee('Batas SPJ')
        ->assertSee('SAKTI')
        ->assertSee('href="'.route('go', $app->slug).'"', false)
        ->assertSee('rel="noopener noreferrer"', false);
});

it('mengembalikan 404 untuk layanan nonaktif atau tidak dikenal', function () {
    Service::factory()->inactive()->create(['slug' => 'nonaktif']);

    $this->get('/layanan/nonaktif')->assertNotFound();
    $this->get('/layanan/tidak-ada')->assertNotFound();
});

it('menampilkan halaman tentang', function () {
    $this->get('/tentang')->assertOk()->assertSee(__('catalog.about_title'));
});

it('mencatat kunjungan beranda dan halaman layanan ke app_events', function () {
    Service::factory()->create(['slug' => 'bmn']);

    $this->get('/');
    $this->get('/layanan/bmn');

    expect(AppEvent::query()->where('event_type', 'catalog.viewed')->sole()->metadata)
        ->toMatchArray(['source' => 'direct'])
        ->and(AppEvent::query()->where('event_type', 'service.viewed')->sole()->metadata)
        ->toMatchArray(['service' => 'bmn', 'source' => 'direct']);
});

it('menyimpan katalog di cache dan mengosongkannya saat layanan berubah', function () {
    $admin = createAdministrator();
    $service = Service::factory()->create(['name' => 'Nama Lama']);
    $repository = app(CatalogRepository::class);

    expect($repository->services()[0]->name)->toBe('Nama Lama')
        ->and(cache()->has(CatalogCache::KEY))->toBeTrue();

    // Perubahan langsung ke database tidak terlihat selama cache berlaku.
    Service::query()->whereKey($service->id)->update(['name' => 'Diubah Diam-diam']);
    expect($repository->services()[0]->name)->toBe('Nama Lama');

    app(UpdateService::class)(
        $admin,
        $service->fresh(),
        ServiceData::fromArray(['name' => 'Nama Baru']),
    );

    expect(cache()->has(CatalogCache::KEY))->toBeFalse()
        ->and($repository->services()[0]->name)->toBe('Nama Baru');
});
