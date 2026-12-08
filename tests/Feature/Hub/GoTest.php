<?php

use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;

beforeEach(function () {
    seedReferenceData();
});

it('meneruskan aplikasi yang sepenuhnya publik dengan 302', function () {
    $service = Service::factory()->public()->create();
    $app = Application::factory()->for($service)->create(['url' => 'https://publik.example.test/']);

    $this->get('/go/'.$app->slug.'?src=wordpress')->assertRedirect('https://publik.example.test/');

    $event = AppEvent::query()->where('event_type', 'application.open_requested')->sole();
    expect($event->outcome)->toBe(EventOutcome::Success)
        ->and($event->metadata)->toMatchArray(['source' => 'wordpress', 'reason' => 'public']);
});

it('mengubah jalur hub menjadi URL lengkap', function () {
    $service = Service::factory()->public()->create();
    $app = Application::factory()->for($service)->create(['url' => '/persuratan']);

    $this->get('/go/'.$app->slug)->assertRedirect(url('/persuratan'));
});

it('menahan aplikasi wajib login atau khusus kantor tanpa membocorkan URL', function (Application $app) {

    $response = $this->get('/go/'.$app->slug)->assertForbidden()->assertSee(__('catalog.pending_title'));

    expect($response->getContent())->not->toContain($app->url)
        ->and(AppEvent::query()->where('event_type', 'application.open_requested')->sole())
        ->outcome->toBe(EventOutcome::Denied)
        ->metadata->toMatchArray(['reason' => 'access_check_pending']);
})->with([
    'wajib login' => fn () => Application::factory()->for(Service::factory())->create(['url' => 'https://login.example.test/x']),
    'khusus kantor' => fn () => Application::factory()->for(Service::factory()->public()->officeOnly())->create(['url' => 'http://10.1.2.3/']),
    'aturan sendiri' => fn () => Application::factory()->for(Service::factory()->public())->ownAccess(['requires_login' => true])->create(['url' => 'https://sendiri.example.test']),
    'dibatasi peran' => fn () => Application::factory()->for(Service::factory()->public()->state(['allowed_roles' => ['pegawai']]))->create(['url' => 'https://peran.example.test']),
]);

it('mengembalikan 404 untuk aplikasi nonaktif, layanan nonaktif, atau slug asing', function () {
    $inactiveApp = Application::factory()->for(Service::factory()->public())->create(['is_active' => false]);
    $inactiveService = Application::factory()->for(Service::factory()->public()->inactive())->create();
    $deletedService = Application::factory()->for(Service::factory()->public())->create();
    $deletedService->service->delete();

    $this->get('/go/'.$inactiveApp->slug)->assertNotFound();
    $this->get('/go/'.$inactiveService->slug)->assertNotFound();
    $this->get('/go/'.$deletedService->slug)->assertNotFound();
    $this->get('/go/tidak-ada')->assertNotFound();
});
