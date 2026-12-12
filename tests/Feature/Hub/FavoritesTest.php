<?php

use App\Modules\Hub\Actions\Catalog\ToggleFavorite;
use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Livewire\Home;
use App\Modules\Hub\Models\Service;
use App\Modules\Hub\Models\ServiceFavorite;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
| F16: pegawai yang login menyematkan layanan favorit di beranda.
*/

beforeEach(function () {
    seedReferenceData();
    $this->employee = User::factory()->create();
});

it('menyematkan dan melepas layanan favorit serta mencatat kejadian', function () {
    $service = Service::factory()->create(['slug' => 'kepegawaian', 'name' => 'Kepegawaian']);

    $this->actingAs($this->employee);

    Livewire::test(Home::class)->call('toggleFavorite', 'kepegawaian')->assertHasNoErrors();

    expect(ServiceFavorite::query()->where('user_id', $this->employee->id)->where('service_id', $service->id)->exists())->toBeTrue();

    Livewire::test(Home::class)->call('toggleFavorite', 'kepegawaian');

    expect(ServiceFavorite::query()->count())->toBe(0)
        ->and(AppEvent::query()->where('event_type', 'catalog.favorite.added')->where('actor_id', $this->employee->id)->count())->toBe(1)
        ->and(AppEvent::query()->where('event_type', 'catalog.favorite.removed')->count())->toBe(1);
});

it('menampilkan bagian Favorit saya berurutan waktu disematkan', function () {
    Service::factory()->create(['slug' => 'alpha', 'name' => 'Layanan Alpha', 'sort_order' => 1]);
    Service::factory()->create(['slug' => 'beta', 'name' => 'Layanan Beta', 'sort_order' => 2]);
    Service::factory()->create(['slug' => 'gamma', 'name' => 'Layanan Gamma', 'sort_order' => 3]);

    $toggle = app(ToggleFavorite::class);
    $toggle($this->employee, 'gamma');
    $toggle($this->employee, 'alpha');

    $this->actingAs($this->employee)->get('/')
        ->assertOk()
        ->assertSee(__('catalog.favorites.heading'))
        ->assertSee(__('catalog.favorites.unpin', ['name' => 'Layanan Gamma']));

    $pinned = Livewire::actingAs($this->employee)->test(Home::class)->viewData('pinned');

    expect(array_map(fn ($service) => $service->slug, $pinned))->toBe(['gamma', 'alpha']);
});

it('menyembunyikan tombol favorit dan bagian Favorit bagi tamu', function () {
    Service::factory()->create(['slug' => 'alpha', 'name' => 'Layanan Alpha']);

    $this->get('/')
        ->assertOk()
        ->assertSee('Layanan Alpha')
        ->assertDontSee('toggleFavorite', false)
        ->assertDontSee(__('catalog.favorites.heading'));
});

it('mengarahkan tamu ke halaman masuk bila memanggil favorit', function () {
    Service::factory()->create(['slug' => 'alpha']);

    Livewire::test(Home::class)->call('toggleFavorite', 'alpha')->assertRedirect(route('login'));

    expect(ServiceFavorite::query()->count())->toBe(0);
});

it('membatasi jumlah favorit', function () {
    $services = Service::factory()->count(ToggleFavorite::MAX + 1)->create();
    $toggle = app(ToggleFavorite::class);

    foreach ($services->take(ToggleFavorite::MAX) as $service) {
        $toggle($this->employee, $service->slug);
    }

    $this->actingAs($this->employee);

    Livewire::test(Home::class)
        ->call('toggleFavorite', $services->last()->slug)
        ->assertHasErrors('favorite');

    expect(ServiceFavorite::query()->where('user_id', $this->employee->id)->count())->toBe(ToggleFavorite::MAX);
});

it('menolak layanan yang tidak tampil di katalog', function (string $state) {
    $service = match ($state) {
        'nonaktif' => Service::factory()->inactive()->create(),
        'terhapus' => tap(Service::factory()->create())->delete(),
        default => null,
    };

    app(ToggleFavorite::class)($this->employee, $service?->slug ?? 'tidak-ada');
})->with(['nonaktif', 'terhapus', 'tidak ada'])->throws(NotFoundHttpException::class);

it('tidak menampilkan favorit yang layanannya kemudian dinonaktifkan', function () {
    $service = Service::factory()->create(['slug' => 'alpha', 'name' => 'Layanan Alpha']);
    app(ToggleFavorite::class)($this->employee, 'alpha');

    $service->update(['is_active' => false]);
    app(CatalogCache::class)->flush();

    $this->actingAs($this->employee)->get('/')
        ->assertOk()
        ->assertSee(__('catalog.favorites.hint'))
        ->assertDontSee('Layanan Alpha');
});

it('menolak akun nonaktif', function () {
    Service::factory()->create(['slug' => 'alpha']);
    $inactive = User::factory()->create(['is_active' => false]);

    app(ToggleFavorite::class)($inactive, 'alpha');
})->throws(AuthorizationException::class);

it('menghapus favorit bila pengguna dihapus', function () {
    Service::factory()->create(['slug' => 'alpha']);
    app(ToggleFavorite::class)($this->employee, 'alpha');

    $this->employee->delete();

    expect(ServiceFavorite::query()->count())->toBe(0);
});
