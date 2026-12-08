<?php

use App\Modules\Hub\Actions\Announcements\CreateAnnouncement;
use App\Modules\Hub\Actions\Announcements\DeleteAnnouncement;
use App\Modules\Hub\Actions\Announcements\UpdateAnnouncement;
use App\Modules\Hub\Actions\Applications\CreateApplication;
use App\Modules\Hub\Actions\Applications\DeleteApplication;
use App\Modules\Hub\Actions\Applications\ReorderApplications;
use App\Modules\Hub\Actions\Applications\UpdateApplication;
use App\Modules\Hub\Actions\Services\AssignServiceOperators;
use App\Modules\Hub\Actions\Services\CreateService;
use App\Modules\Hub\Actions\Services\DeleteService;
use App\Modules\Hub\Actions\Services\ReorderServices;
use App\Modules\Hub\Actions\Services\RestoreService;
use App\Modules\Hub\Actions\Services\SetServiceActive;
use App\Modules\Hub\Actions\Services\UpdateService;
use App\Modules\Hub\Actions\Services\UpdateServiceAccess;
use App\Modules\Hub\Actions\Users\CreateUser;
use App\Modules\Hub\Actions\Users\UpdateUser;
use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Data\AnnouncementData;
use App\Modules\Hub\Data\ApplicationData;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Data\UserData;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Models\Announcement;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\AppEvent;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    seedReferenceData();
    $this->admin = createAdministrator();
});

function eventCount(string $type): int
{
    return AppEvent::query()->where('event_type', $type)->count();
}

describe('layanan', function () {
    it('membuat layanan dengan slug unik, aturan akses, dan urutan terakhir', function () {
        Service::factory()->create(['slug' => 'keuangan', 'sort_order' => 7]);

        $service = app(CreateService::class)(
            $this->admin,
            ServiceData::fromArray(['name' => 'Keuangan', 'tags' => ['SPJ', ' spj ', '']]),
            new AccessRules(requiresLogin: false, networkScope: NetworkScope::OfficeOnly),
        );

        expect($service->slug)->toBe('keuangan-2')
            ->and($service->sort_order)->toBe(8)
            ->and($service->requires_login)->toBeFalse()
            ->and($service->network_scope)->toBe(NetworkScope::OfficeOnly)
            ->and($service->tags->pluck('name')->all())->toBe(['SPJ']);
    });

    it('menolak operator membuat, menghapus, mengurutkan, atau menonaktifkan layanan', function (Closure $call) {
        $service = Service::factory()->create();
        $operator = createServiceOperator($service);

        $call($operator, $service);
    })->with([
        'buat' => fn (User $u) => app(CreateService::class)($u, new ServiceData(name: 'X')),
        'hapus' => fn (User $u, Service $s) => app(DeleteService::class)($u, $s),
        'urutkan' => fn (User $u, Service $s) => app(ReorderServices::class)($u, [$s->id]),
        'nonaktif' => fn (User $u, Service $s) => app(SetServiceActive::class)($u, $s, false),
        'akses' => fn (User $u, Service $s) => app(UpdateServiceAccess::class)($u, $s, new AccessRules(true, NetworkScope::Anywhere)),
        'operator' => fn (User $u, Service $s) => app(AssignServiceOperators::class)($u, $s, []),
    ])->throws(AuthorizationException::class);

    it('mengizinkan admin mengganti slug dan mencatat perubahan field', function () {
        $service = Service::factory()->create(['slug' => 'lama', 'name' => 'Lama']);

        app(UpdateService::class)($this->admin, $service, ServiceData::fromArray(['name' => 'Baru', 'slug' => 'baru']));

        expect($service->fresh()->slug)->toBe('baru')
            ->and(AppEvent::query()->where('event_type', 'service.updated')->sole()->metadata['changed_fields'])
            ->toContain('name', 'slug');
    });

    it('mengabaikan perubahan slug dari operator', function () {
        $service = Service::factory()->create(['slug' => 'tetap']);
        $operator = createServiceOperator($service);

        app(UpdateService::class)($operator, $service, ServiceData::fromArray(['name' => 'Nama', 'slug' => 'ganti']));

        expect($service->fresh()->slug)->toBe('tetap');
    });

    it('tidak mencatat ulang aktivasi bila status tidak berubah', function () {
        $service = Service::factory()->create(['is_active' => true]);

        app(SetServiceActive::class)($this->admin, $service, true);
        app(SetServiceActive::class)($this->admin, $service, false);

        expect(eventCount('service.activated'))->toBe(0)
            ->and(eventCount('service.deactivated'))->toBe(1);
    });

    it('menghapus lunak dan memulihkan layanan', function () {
        $service = Service::factory()->create();

        app(DeleteService::class)($this->admin, $service);
        expect(Service::query()->find($service->id))->toBeNull();

        app(RestoreService::class)($this->admin, Service::withTrashed()->findOrFail($service->id));
        expect(Service::query()->find($service->id))->not->toBeNull();
    });

    it('hanya menugaskan pengguna aktif ber-role operator layanan', function (Closure $makeUser) {
        $service = Service::factory()->create();

        app(AssignServiceOperators::class)($this->admin, $service, [$makeUser()->id]);
    })->with([
        'pegawai biasa' => fn () => createUserWithRole('pegawai'),
        'operator nonaktif' => fn () => createUserWithRole(User::ROLE_SERVICE_OPERATOR, ['is_active' => false]),
    ])->throws(ValidationException::class);

    it('mempertahankan tanggal penugasan operator lama saat menambah operator baru', function () {
        $service = Service::factory()->create();
        $first = createUserWithRole(User::ROLE_SERVICE_OPERATOR);
        $second = createUserWithRole(User::ROLE_SERVICE_OPERATOR);

        $this->travelTo(now()->subMonth());
        app(AssignServiceOperators::class)($this->admin, $service, [$first->id]);
        $this->travelBack();
        $assignedAt = $service->operators()->sole()->pivot->created_at;

        app(AssignServiceOperators::class)($this->admin, $service, [$first->id, $second->id]);
        app(AssignServiceOperators::class)($this->admin, $service, [$first->id, $second->id]);

        expect((string) $service->operators()->whereKey($first->id)->sole()->pivot->created_at)->toBe((string) $assignedAt)
            ->and(eventCount('service.operators_changed'))->toBe(2);

        app(AssignServiceOperators::class)($this->admin, $service, [$second->id]);
        expect($service->operators()->pluck('users.id')->all())->toBe([$second->id]);
    });
});

describe('aplikasi', function () {
    it('membuat, mengubah, mengurutkan, dan menghapus aplikasi', function () {
        $service = Service::factory()->create();

        $a = app(CreateApplication::class)($this->admin, $service, ApplicationData::fromArray([
            'name' => 'SAKTI', 'url' => 'https://sakti.example.test',
        ]));
        $b = app(CreateApplication::class)($this->admin, $service, ApplicationData::fromArray([
            'name' => 'SAKTI', 'url' => 'https://sakti-2.example.test',
        ]));

        expect($a->slug)->toBe('sakti')->and($b->slug)->toBe('sakti-2')
            ->and($b->sort_order)->toBeGreaterThan($a->sort_order);

        app(UpdateApplication::class)($this->admin, $a, ApplicationData::fromArray([
            'name' => 'SAKTI Web', 'url' => 'https://sakti.example.test', 'slug' => 'sakti-web',
            'inherit_access' => false, 'requires_login' => false, 'network_scope' => 'anywhere',
        ]));

        $a->refresh();
        expect($a->name)->toBe('SAKTI Web')
            ->and($a->slug)->toBe('sakti-web')
            ->and($a->effectiveAccess()->isPublic())->toBeTrue()
            ->and(eventCount('application.access_changed'))->toBe(1);

        app(ReorderApplications::class)($this->admin, $service, [$b->id, $a->id]);
        expect($b->fresh()->sort_order)->toBe(1)->and($a->fresh()->sort_order)->toBe(2);

        app(DeleteApplication::class)($this->admin, $a);
        expect(Application::query()->find($a->id))->toBeNull()
            ->and(eventCount('application.deleted'))->toBe(1);
    });

    it('menolak operator mengubah aturan akses aplikasi', function () {
        $service = Service::factory()->create();
        $app = Application::factory()->for($service)->create();
        $operator = createServiceOperator($service);

        app(UpdateApplication::class)($operator, $app, ApplicationData::fromArray([
            'name' => $app->name, 'url' => $app->url, 'inherit_access' => false, 'requires_login' => false,
        ]));
    })->throws(AuthorizationException::class);

    it('menolak operator mengelola aplikasi layanan lain', function () {
        $service = Service::factory()->create();
        $operator = createServiceOperator(Service::factory()->create());

        app(CreateApplication::class)($operator, $service, new ApplicationData(name: 'X', url: 'https://x.example.test'));
    })->throws(AuthorizationException::class);
});

describe('pengumuman', function () {
    it('membuat, mengubah, dan menghapus pengumuman umum sebagai admin', function () {
        $announcement = app(CreateAnnouncement::class)($this->admin, AnnouncementData::fromArray([
            'title' => 'Libur nasional', 'level' => 'warning',
        ]));

        app(UpdateAnnouncement::class)($this->admin, $announcement, AnnouncementData::fromArray([
            'title' => 'Libur nasional dan cuti bersama', 'level' => 'warning',
        ]));
        expect($announcement->fresh()->title)->toBe('Libur nasional dan cuti bersama');

        app(DeleteAnnouncement::class)($this->admin, $announcement);
        expect(Announcement::query()->count())->toBe(0)
            ->and(eventCount('announcement.created') + eventCount('announcement.updated') + eventCount('announcement.deleted'))->toBe(3);
    });

    it('menolak operator membuat pengumuman umum', function () {
        $operator = createServiceOperator(Service::factory()->create());

        app(CreateAnnouncement::class)($operator, new AnnouncementData(title: 'Umum'));
    })->throws(AuthorizationException::class);

    it('menolak operator memindahkan pengumuman ke layanan lain', function () {
        $own = Service::factory()->create();
        $other = Service::factory()->create();
        $operator = createServiceOperator($own);
        $announcement = Announcement::factory()->for($own)->create();

        app(UpdateAnnouncement::class)($operator, $announcement, new AnnouncementData(title: 'Pindah', serviceId: $other->id));
    })->throws(AuthorizationException::class);
});

describe('pengguna', function () {
    it('membuat pengguna dengan email kecil dan NIP angka saja', function () {
        $user = app(CreateUser::class)($this->admin, UserData::fromArray([
            'name' => 'Budi', 'email' => ' Budi@Example.TEST ', 'nip' => '19800101 200501 1 001', 'roles' => ['pegawai'],
        ]));

        expect($user->email)->toBe('budi@example.test')
            ->and($user->nip)->toBe('198001012005011001')
            ->and($user->password)->toBeNull()
            ->and($user->hasRole('pegawai'))->toBeTrue()
            ->and(eventCount('user.created'))->toBe(1);
    });

    it('menolak peran yang tidak dikenal', function () {
        app(CreateUser::class)($this->admin, new UserData(name: 'X', email: 'x@example.test', roles: ['superuser']));
    })->throws(ValidationException::class);

    it('menolak selain administrator mengelola pengguna', function () {
        $operator = createUserWithRole(User::ROLE_SERVICE_OPERATOR);

        app(UpdateUser::class)($operator, $this->admin, new UserData(name: 'X', email: 'x@example.test'));
    })->throws(AuthorizationException::class);

    it('mencegah administrator menonaktifkan akunnya sendiri', function () {
        app(UpdateUser::class)($this->admin, $this->admin, new UserData(
            name: $this->admin->name,
            email: $this->admin->email,
            isActive: false,
            roles: [User::ROLE_ADMINISTRATOR],
        ));
    })->throws(ValidationException::class);

    it('tidak mencatat perubahan peran bila peran sama', function () {
        $user = createUserWithRole('pegawai');

        app(UpdateUser::class)($this->admin, $user, new UserData(name: 'Nama Baru', email: $user->email, roles: ['pegawai']));

        expect(eventCount('role.changed'))->toBe(0)
            ->and(eventCount('user.updated'))->toBe(1);
    });
});
