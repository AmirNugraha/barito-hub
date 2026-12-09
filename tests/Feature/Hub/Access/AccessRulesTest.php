<?php

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\AccessDecision;
use App\Modules\Hub\Access\AccessRule;
use App\Modules\Hub\Access\CheckServiceAccess;
use App\Modules\Hub\Access\Rules\LoginRequiredRule;
use App\Modules\Hub\Access\Rules\OfficeNetworkRule;
use App\Modules\Hub\Access\Rules\RegisteredUserRule;
use App\Modules\Hub\Access\Rules\RoleRule;
use App\Modules\Hub\Access\Rules\UnitRule;
use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Enums\NetworkScope;
use App\Shared\Contracts\OfficeIpProvider;
use App\Shared\Models\Unit;
use App\Shared\Models\User;

/*
| Setiap AccessRule diuji sendiri, lalu urutan rangkaian CheckServiceAccess.
*/

beforeEach(function () {
    seedReferenceData();
});

function accessRules(array $overrides = []): AccessRules
{
    return AccessRules::fromArray([
        'requires_login' => false,
        'network_scope' => NetworkScope::Anywhere->value,
        ...$overrides,
    ]);
}

function fakeOfficeProvider(array $networks): OfficeIpProvider
{
    return new class($networks) implements OfficeIpProvider
    {
        public function __construct(private readonly array $list) {}

        public function networks(): array
        {
            return $this->list;
        }
    };
}

describe('LoginRequiredRule', function () {
    it('menolak tamu bila wajib login atau dibatasi peran/seksi', function (array $rules) {
        $decision = (new LoginRequiredRule)->check(new AccessContext(accessRules($rules), null, null));

        expect($decision->result)->toBe(AccessResult::NeedLogin);
    })->with([
        'wajib login' => [['requires_login' => true]],
        'dibatasi peran' => [['allowed_roles' => ['pegawai']]],
        'dibatasi seksi' => [['allowed_units' => [1]]],
    ]);

    it('mengizinkan tamu untuk aplikasi publik dan pengguna yang login', function () {
        $rule = new LoginRequiredRule;

        expect($rule->check(new AccessContext(accessRules(), null, null))->allowed())->toBeTrue()
            ->and($rule->check(new AccessContext(accessRules(['requires_login' => true]), User::factory()->create(), null))->allowed())->toBeTrue();
    });
});

describe('RegisteredUserRule', function () {
    it('menolak pengguna nonaktif dan mengizinkan pengguna aktif atau tamu', function () {
        $rule = new RegisteredUserRule;

        expect($rule->check(new AccessContext(accessRules(), User::factory()->inactive()->create(), null))->result)->toBe(AccessResult::NotRegistered)
            ->and($rule->check(new AccessContext(accessRules(), User::factory()->create(), null))->allowed())->toBeTrue()
            ->and($rule->check(new AccessContext(accessRules(), null, null))->allowed())->toBeTrue();
    });
});

describe('RoleRule', function () {
    it('memeriksa peran bila allowed_roles terisi', function () {
        $rule = new RoleRule;
        $rules = accessRules(['allowed_roles' => ['pimpinan']]);

        expect($rule->check(new AccessContext($rules, createUserWithRole('pegawai'), null))->result)->toBe(AccessResult::RoleDenied)
            ->and($rule->check(new AccessContext($rules, createUserWithRole('pimpinan'), null))->allowed())->toBeTrue()
            ->and($rule->check(new AccessContext(accessRules(), createUserWithRole('pegawai'), null))->allowed())->toBeTrue();
    });
});

describe('UnitRule', function () {
    it('memeriksa seksi bila allowed_units terisi', function () {
        $rhl = Unit::query()->where('code', 'RHL')->value('id');
        $pe = Unit::query()->where('code', 'PE')->value('id');
        $rule = new UnitRule;
        $rules = accessRules(['allowed_units' => [$rhl]]);

        expect($rule->check(new AccessContext($rules, User::factory()->create(['unit_id' => $pe]), null))->result)->toBe(AccessResult::UnitDenied)
            ->and($rule->check(new AccessContext($rules, User::factory()->create(['unit_id' => null]), null))->result)->toBe(AccessResult::UnitDenied)
            ->and($rule->check(new AccessContext($rules, User::factory()->create(['unit_id' => $rhl]), null))->allowed())->toBeTrue()
            ->and($rule->check(new AccessContext(accessRules(), User::factory()->create(['unit_id' => $pe]), null))->allowed())->toBeTrue();
    });
});

describe('OfficeNetworkRule', function () {
    it('menggabungkan semua penyedia IP kantor', function (?string $ip, AccessResult $expected) {
        $rule = new OfficeNetworkRule([fakeOfficeProvider(['203.0.113.0/28']), fakeOfficeProvider(['198.51.100.9'])]);
        $rules = accessRules(['network_scope' => NetworkScope::OfficeOnly->value]);

        expect($rule->check(new AccessContext($rules, null, $ip))->result)->toBe($expected);
    })->with([
        'dalam CIDR' => ['203.0.113.5', AccessResult::Allowed],
        'IP DDNS' => ['198.51.100.9', AccessResult::Allowed],
        'di luar' => ['192.0.2.1', AccessResult::OutsideOffice],
        'tanpa IP' => [null, AccessResult::OutsideOffice],
    ]);

    it('menolak bila belum ada IP kantor sama sekali dan mengabaikan aplikasi tanpa batas jaringan', function () {
        $rule = new OfficeNetworkRule([fakeOfficeProvider([])]);

        expect($rule->check(new AccessContext(accessRules(['network_scope' => 'office_only']), null, '203.0.113.5'))->result)->toBe(AccessResult::OutsideOffice)
            ->and($rule->check(new AccessContext(accessRules(), null, '192.0.2.1'))->allowed())->toBeTrue();
    });
});

describe('CheckServiceAccess', function () {
    it('berhenti pada penolakan pertama sesuai urutan aturan', function () {
        $calls = [];
        $make = function (string $name, ?AccessResult $deny) use (&$calls): AccessRule {
            return new class($name, $deny, $calls) implements AccessRule
            {
                public function __construct(private string $name, private ?AccessResult $deny, private array &$calls) {}

                public function check(AccessContext $context): AccessDecision
                {
                    $this->calls[] = $this->name;

                    return $this->deny ? AccessDecision::deny($this->deny) : AccessDecision::allow();
                }
            };
        };

        $check = new CheckServiceAccess([$make('a', null), $make('b', AccessResult::RoleDenied), $make('c', AccessResult::OutsideOffice)]);
        $decision = $check(new AccessContext(accessRules(), null, null));

        expect($decision->result)->toBe(AccessResult::RoleDenied)
            ->and($calls)->toBe(['a', 'b']);
    });

    it('mengizinkan bila semua aturan lolos', function () {
        expect((new CheckServiceAccess([]))(new AccessContext(accessRules(), null, null))->allowed())->toBeTrue();
    });

    it('didaftarkan dengan urutan login, terdaftar, peran, seksi, jaringan', function () {
        $rules = iterator_to_array((function () {
            yield from $this->rules;
        })->call(app(CheckServiceAccess::class)), false);

        expect(array_map(fn (object $rule): string => $rule::class, $rules))->toBe([
            LoginRequiredRule::class,
            RegisteredUserRule::class,
            RoleRule::class,
            UnitRule::class,
            OfficeNetworkRule::class,
        ]);
    });
});

it('AccessDecision tidak bisa menolak dengan hasil allowed', function () {
    AccessDecision::deny(AccessResult::Allowed);
})->throws(InvalidArgumentException::class);
