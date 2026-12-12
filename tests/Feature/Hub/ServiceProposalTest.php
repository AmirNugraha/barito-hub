<?php

use App\Modules\Hub\Actions\Proposals\ReviewServiceProposal;
use App\Modules\Hub\Actions\Proposals\SubmitServiceProposal;
use App\Modules\Hub\Data\ProposalData;
use App\Modules\Hub\Enums\ProposalStatus;
use App\Modules\Hub\Filament\Resources\ServiceProposals\Pages\ListServiceProposals;
use App\Modules\Hub\Filament\Resources\ServiceProposals\ServiceProposalResource;
use App\Modules\Hub\Livewire\ProposeService;
use App\Modules\Hub\Models\ServiceProposal;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| F16: pegawai mengusulkan layanan baru di /usulan-layanan; administrator
| menerima atau menolak usulan beserta catatan di /admin.
*/

beforeEach(function () {
    seedReferenceData();
    $this->unit = Unit::query()->where('code', 'PK')->sole();
    $this->employee = User::factory()->create(['unit_id' => $this->unit->id]);
});

function proposalInput(array $overrides = []): array
{
    return array_merge([
        'title' => 'Aplikasi presensi lapangan',
        'description' => 'Petugas lapangan perlu mencatat kehadiran saat kegiatan penanaman.',
        'reference_url' => 'https://contoh.example.test/presensi',
    ], $overrides);
}

function submitProposal(User $user, array $overrides = []): ServiceProposal
{
    return app(SubmitServiceProposal::class)($user, ProposalData::fromInput(proposalInput($overrides)));
}

it('meminta login sebelum membuka halaman usulan', function () {
    $this->get(route('proposals.create'))->assertRedirect(route('login'));
});

it('menampilkan tautan Usulkan layanan hanya bagi pegawai yang login', function () {
    $this->get('/')->assertOk()->assertDontSee(route('proposals.create'));

    $this->actingAs($this->employee)->get('/')->assertOk()->assertSee(route('proposals.create'));
});

it('mengirim usulan dengan seksi dari akun dan mencatat kejadian', function () {
    $this->actingAs($this->employee)->get(route('proposals.create'))
        ->assertOk()
        ->assertSee($this->unit->name);

    Livewire::actingAs($this->employee)->test(ProposeService::class)
        ->set('title', 'Aplikasi presensi lapangan')
        ->set('description', 'Petugas lapangan perlu mencatat kehadiran saat kegiatan penanaman.')
        ->set('reference_url', '')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSet('title', '')
        ->assertSee('Aplikasi presensi lapangan')
        ->assertSee(__('proposals.status.diajukan'));

    $proposal = ServiceProposal::query()->sole();

    expect($proposal->user_id)->toBe($this->employee->id)
        ->and($proposal->unit_id)->toBe($this->unit->id)
        ->and($proposal->status)->toBe(ProposalStatus::Submitted)
        ->and($proposal->reference_url)->toBeNull();

    $event = AppEvent::query()->where('event_type', 'proposal.submitted')->sole();

    expect($event->actor_id)->toBe($this->employee->id)
        ->and($event->metadata)->toEqual(['unit_id' => $this->unit->id]);
});

it('memvalidasi isian usulan', function (array $input, string $field) {
    Livewire::actingAs($this->employee)->test(ProposeService::class)
        ->set($input)
        ->call('submit')
        ->assertHasErrors($field);

    expect(ServiceProposal::query()->count())->toBe(0);
})->with([
    'nama terlalu pendek' => [['title' => 'App', 'description' => str_repeat('a', 30)], 'title'],
    'kebutuhan terlalu pendek' => [['title' => 'Aplikasi baru', 'description' => 'singkat'], 'description'],
    'tautan bukan http' => [['title' => 'Aplikasi baru', 'description' => str_repeat('a', 30), 'reference_url' => 'javascript:alert(1)'], 'reference_url'],
]);

it('membatasi usulan yang belum ditinjau', function () {
    foreach (range(1, SubmitServiceProposal::MAX_PENDING) as $i) {
        submitProposal($this->employee, ['title' => "Usulan nomor {$i}"]);
    }

    expect(fn () => submitProposal($this->employee))->toThrow(ValidationException::class);

    // Setelah satu ditinjau, pegawai boleh mengirim lagi.
    $admin = createAdministrator();
    app(ReviewServiceProposal::class)($admin, ServiceProposal::query()->first(), 'diterima', null);

    submitProposal($this->employee, ['title' => 'Usulan setelah tinjauan']);

    expect(ServiceProposal::query()->count())->toBe(SubmitServiceProposal::MAX_PENDING + 1);
});

it('hanya menampilkan usulan milik sendiri', function () {
    $other = User::factory()->create();
    submitProposal($other, ['title' => 'Usulan pegawai lain']);
    submitProposal($this->employee, ['title' => 'Usulan saya sendiri']);

    $this->actingAs($this->employee)->get(route('proposals.create'))
        ->assertOk()
        ->assertSee('Usulan saya sendiri')
        ->assertDontSee('Usulan pegawai lain');
});

it('menolak akun nonaktif', function () {
    $inactive = User::factory()->create(['is_active' => false]);

    submitProposal($inactive);
})->throws(AuthorizationException::class);

it('menerima dan menolak usulan dari panel admin dengan catatan', function () {
    $accept = submitProposal($this->employee, ['title' => 'Usulan diterima']);
    $reject = submitProposal($this->employee, ['title' => 'Usulan ditolak']);
    $admin = createAdministrator();
    Filament::setCurrentPanel('admin');
    $this->actingAs($admin);

    $this->get(ServiceProposalResource::getUrl())->assertOk()->assertSee('Usulan diterima');

    Livewire::test(ListServiceProposals::class)
        ->callAction(TestAction::make('review')->table($accept), ['status' => 'diterima', 'review_note' => ''])
        ->assertHasNoFormErrors();

    // Penolakan tanpa catatan ditolak; aksi tetap terbuka sehingga dicoba di komponen baru.
    Livewire::test(ListServiceProposals::class)
        ->callAction(TestAction::make('review')->table($reject), ['status' => 'ditolak', 'review_note' => ''])
        ->assertHasFormErrors(['review_note']);

    expect($reject->fresh()->status)->toBe(ProposalStatus::Submitted);

    Livewire::test(ListServiceProposals::class)
        ->callAction(TestAction::make('review')->table($reject), ['status' => 'ditolak', 'review_note' => 'Sudah tersedia di aplikasi lain.'])
        ->assertHasNoFormErrors();

    expect($accept->fresh())
        ->status->toBe(ProposalStatus::Accepted)
        ->reviewed_by->toBe($admin->id)
        ->reviewed_at->not->toBeNull()
        ->and($reject->fresh())
        ->status->toBe(ProposalStatus::Rejected)
        ->review_note->toBe('Sudah tersedia di aplikasi lain.');

    expect(AppEvent::query()->where('event_type', 'proposal.reviewed')->pluck('metadata')->all())
        ->toEqual([['status' => 'diterima'], ['status' => 'ditolak']]);

    // Pengusul melihat keputusan dan catatannya.
    $this->actingAs($this->employee)->get(route('proposals.create'))
        ->assertSee(__('proposals.status.ditolak'))
        ->assertSee('Sudah tersedia di aplikasi lain.');
});

it('menyembunyikan aksi tinjau untuk usulan yang sudah ditinjau', function () {
    $proposal = submitProposal($this->employee);
    $admin = createAdministrator();
    app(ReviewServiceProposal::class)($admin, $proposal, 'diterima', null);
    Filament::setCurrentPanel('admin');
    $this->actingAs($admin);

    Livewire::test(ListServiceProposals::class)
        ->assertActionHidden(TestAction::make('review')->table($proposal));

    expect(fn () => app(ReviewServiceProposal::class)($admin, $proposal->fresh(), 'ditolak', 'Ubah keputusan'))
        ->toThrow(AuthorizationException::class);
});

it('menolak status tinjauan yang tidak dikenal', function () {
    $proposal = submitProposal($this->employee);

    app(ReviewServiceProposal::class)(createAdministrator(), $proposal, 'diajukan', null);
})->throws(ValidationException::class);

it('hanya administrator yang meninjau usulan', function (string $role) {
    submitProposal($this->employee);
    Filament::setCurrentPanel('admin');
    $user = $role === User::ROLE_LEADER ? createLeader('PIMP') : createUserWithRole($role);

    $this->actingAs($user)->get(ServiceProposalResource::getUrl())->assertForbidden();

    expect(fn () => app(ReviewServiceProposal::class)($user, ServiceProposal::query()->sole(), 'diterima', null))
        ->toThrow(AuthorizationException::class);
})->with([User::ROLE_SERVICE_OPERATOR, User::ROLE_LEADER]);

it('menampilkan jumlah usulan yang menunggu di menu', function () {
    submitProposal($this->employee);
    submitProposal($this->employee, ['title' => 'Usulan kedua']);
    $this->actingAs(createAdministrator());

    expect(ServiceProposalResource::getNavigationBadge())->toBe('2');
});
