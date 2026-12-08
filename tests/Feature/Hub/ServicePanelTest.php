<?php

use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Filament\Resources\Services\Pages\CreateService;
use App\Modules\Hub\Filament\Resources\Services\Pages\EditService;
use App\Modules\Hub\Filament\Resources\Services\Pages\EditServiceAccess;
use App\Modules\Hub\Filament\Resources\Services\Pages\ListServices;
use App\Modules\Hub\Filament\Resources\Services\RelationManagers\ApplicationsRelationManager;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Resources\Users\Pages\CreateUser;
use App\Modules\Hub\Filament\Resources\Users\Pages\EditUser;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');
    $this->admin = createAdministrator();
    $this->actingAs($this->admin);
});

it('membuat layanan dengan tag dan mencatat kejadian', function () {
    Livewire::test(CreateService::class)
        ->fillForm([
            'name' => 'Klinik Persemaian',
            'icon' => 'globe-asia-australia',
            'short_description' => 'Konsultasi bibit',
            'tags' => ['bibit', 'persemaian'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->where('slug', 'klinik-persemaian')->sole();

    expect($service->tags->pluck('name')->sort()->values()->all())->toBe(['bibit', 'persemaian'])
        ->and(AppEvent::query()->where('event_type', 'service.created')->where('subject_id', (string) $service->id)->exists())->toBeTrue();
});

it('menugaskan operator layanan lewat form ubah', function () {
    $service = Service::factory()->create();
    $operator = createUserWithRole(User::ROLE_SERVICE_OPERATOR);

    Livewire::test(EditService::class, ['record' => $service->getRouteKey()])
        ->fillForm(['operator_ids' => [$operator->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->isOperatedBy($operator))->toBeTrue()
        ->and(AppEvent::query()->where('event_type', 'service.operators_changed')->exists())->toBeTrue();
});

it('menyimpan aturan akses di halaman terpisah', function () {
    $service = Service::factory()->create();
    $unit = Unit::query()->where('code', 'RHL')->sole();

    $this->get(ServiceResource::getUrl('access', ['record' => $service]))->assertOk();

    Livewire::test(EditServiceAccess::class, ['record' => $service->getRouteKey()])
        ->fillForm([
            'requires_login' => true,
            'network_scope' => NetworkScope::OfficeOnly->value,
            'allowed_roles' => ['pegawai'],
            'allowed_units' => [$unit->id],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $service->fresh();

    expect($fresh->network_scope)->toBe(NetworkScope::OfficeOnly)
        ->and($fresh->allowed_roles)->toBe(['pegawai'])
        ->and(array_map(intval(...), $fresh->allowed_units))->toBe([$unit->id])
        ->and(AppEvent::query()->where('event_type', 'service.access_changed')->exists())->toBeTrue();
});

it('mengurutkan layanan dengan seret-lepas lewat Action', function () {
    $a = Service::factory()->create(['sort_order' => 1]);
    $b = Service::factory()->create(['sort_order' => 2]);

    Livewire::test(ListServices::class)->call('reorderTable', [$b->id, $a->id]);

    expect($b->fresh()->sort_order)->toBe(1)
        ->and($a->fresh()->sort_order)->toBe(2)
        ->and(AppEvent::query()->where('event_type', 'service.reordered')->exists())->toBeTrue();
});

it('menonaktifkan, menghapus, dan memulihkan layanan', function () {
    $service = Service::factory()->create();

    Livewire::test(ListServices::class)
        ->call('updateTableColumnState', 'is_active', (string) $service->getKey(), false);
    expect($service->fresh()->is_active)->toBeFalse();

    Livewire::test(ListServices::class)->callTableAction('delete', $service);
    expect($service->fresh()->trashed())->toBeTrue();

    Livewire::test(ListServices::class)
        ->filterTable('trashed', true)
        ->callTableAction('restore', $service);
    expect($service->fresh()->trashed())->toBeFalse();

    expect(AppEvent::query()->whereIn('event_type', ['service.deactivated', 'service.deleted', 'service.restored'])->count())->toBe(3);
});

it('mengelola aplikasi dengan aturan akses sendiri', function () {
    $service = Service::factory()->create();

    Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $service, 'pageClass' => EditService::class])
        ->callAction(TestAction::make('create')->table(), [
            'name' => 'SIMPEG',
            'url' => 'http://intranet.local/simpeg',
            'inherit_access' => false,
            'requires_login' => true,
            'network_scope' => NetworkScope::OfficeOnly->value,
        ])
        ->assertHasNoFormErrors();

    $app = Application::query()->where('slug', 'simpeg')->sole();

    expect($app->inherit_access)->toBeFalse()
        ->and($app->effectiveAccess()->isOfficeOnly())->toBeTrue();
});

it('menolak URL aplikasi yang bukan http(s) atau jalur hub', function () {
    $service = Service::factory()->create();

    Livewire::test(ApplicationsRelationManager::class, ['ownerRecord' => $service, 'pageClass' => EditService::class])
        ->callAction(TestAction::make('create')->table(), ['name' => 'Berbahaya', 'url' => 'javascript:alert(1)'])
        ->assertHasFormErrors(['url' => 'regex']);
});

it('membuat dan mengubah pengguna beserta perannya', function () {
    $unit = Unit::query()->where('code', 'PK')->sole();

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Siti Operator',
            'email' => 'Siti@Example.test',
            'nip' => '198001012005012001',
            'unit_id' => $unit->id,
            'roles' => [User::ROLE_SERVICE_OPERATOR],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::query()->where('email', 'siti@example.test')->sole();
    expect($user->hasRole(User::ROLE_SERVICE_OPERATOR))->toBeTrue();

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->assertFormSet(['roles' => [User::ROLE_SERVICE_OPERATOR]])
        ->fillForm(['roles' => ['pegawai'], 'is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    $user->refresh();
    expect($user->hasRole('pegawai'))->toBeTrue()
        ->and($user->hasRole(User::ROLE_SERVICE_OPERATOR))->toBeFalse()
        ->and($user->is_active)->toBeFalse()
        ->and(AppEvent::query()->where('event_type', 'role.changed')->count())->toBe(2);
});

it('mencegah administrator mengunci dirinya sendiri', function () {
    Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
        ->fillForm(['roles' => ['pegawai']])
        ->call('save')
        ->assertHasErrors(['roles']);

    expect($this->admin->fresh()->isAdministrator())->toBeTrue();
});
