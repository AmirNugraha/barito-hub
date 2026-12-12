<?php

use App\Modules\Bmn\Models\Item;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\UnitScope;

/*
| Cakupan unit pimpinan (AC18): pimpinan balai (unit "melihat semua seksi")
| dan administrator melihat semua unit; kepala seksi atau subbagian hanya
| unitnya; peran lain tidak melihat apa pun.
*/

beforeEach(fn () => seedReferenceData());

function unitIdOf(string $code): int
{
    return (int) Unit::query()->where('code', $code)->value('id');
}

it('menentukan cakupan unit menurut peran dan unit', function (Closure $user, bool $all, array $codes) {
    $scope = UnitScope::for($user());

    expect($scope->isAll())->toBe($all)
        ->and($scope->unitIds())->toBe(array_map(unitIdOf(...), $codes));
})->with([
    'administrator' => [fn () => createAdministrator(), true, []],
    'pimpinan balai' => [fn () => createLeader('PIMP'), true, []],
    'kepala seksi RHL' => [fn () => createLeader('RHL'), false, ['RHL']],
    'kepala subbagian TU' => [fn () => createLeader('TU'), false, ['TU']],
    'pimpinan tanpa unit' => [fn () => createUserWithRole(User::ROLE_LEADER), false, []],
    'pimpinan nonaktif' => [fn () => createLeader('PIMP', ['is_active' => false]), false, []],
    'pegawai' => [fn () => createUserWithRole('pegawai', ['unit_id' => unitIdOf('PIMP')]), false, []],
    'operator layanan' => [fn () => createUserWithRole(User::ROLE_SERVICE_OPERATOR, ['unit_id' => unitIdOf('PIMP')]), false, []],
]);

it('menyempitkan cakupan hanya ke unit yang diizinkan', function () {
    $rhl = UnitScope::for(createLeader('RHL'));
    $all = UnitScope::all();

    expect($rhl->narrow(unitIdOf('TU'))->unitIds())->toBe([unitIdOf('RHL')])
        ->and($rhl->narrow(null)->unitIds())->toBe([unitIdOf('RHL')])
        ->and($all->narrow(unitIdOf('TU'))->unitIds())->toBe([unitIdOf('TU')])
        ->and($all->narrow(unitIdOf('TU'))->isAll())->toBeFalse()
        ->and(UnitScope::none()->allows(unitIdOf('TU')))->toBeFalse()
        ->and($all->allows(null))->toBeTrue()
        ->and($rhl->allows(null))->toBeFalse();
});

it('membatasi kueri lewat query scope', function () {
    seedBmn();
    $operator = createBmnOperator();
    registerItem($operator);
    registerItem($operator, ['unit_id' => unitIdOf('RHL')]);

    $count = fn (UnitScope $scope): int => $scope->apply(Item::query(), 'unit_id')->count();

    expect($count(UnitScope::all()))->toBe(2)
        ->and($count(UnitScope::units(unitIdOf('RHL'))))->toBe(1)
        ->and($count(UnitScope::none()))->toBe(0);
});
