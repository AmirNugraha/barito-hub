<?php

use App\Modules\Bmn\Filament\Pages\BmnOverview;
use App\Modules\Bmn\Filament\Pages\BmnReports;
use App\Modules\Bmn\Filament\Resources\Categories\CategoryResource;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Resources\Items\Pages\ViewItem;
use App\Modules\Bmn\Filament\Resources\Items\RelationManagers\LoansRelationManager;
use App\Modules\Bmn\Filament\Resources\Loans\Pages\ListLoans;
use App\Modules\Bmn\Filament\Resources\Locations\LocationResource;
use App\Modules\Bmn\Filament\Resources\Repairs\RepairResource;
use App\Shared\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
| Panel /bmn (S7, AC10): pegawai melihat barang dan pinjamannya sendiri;
| Operator BMN dengan TOTP mengelola semuanya. Label QR membuka detail
| barang setelah login.
*/

beforeEach(function () {
    seedBmn();
    Filament::setCurrentPanel('bmn');
});

/**
 * @return list<string>
 */
function bmnOperatorOnlyUrls(): array
{
    return [
        BmnOverview::getUrl(),
        BmnReports::getUrl(),
        ItemResource::getUrl('create'),
        RepairResource::getUrl('index'),
        CategoryResource::getUrl('index'),
        LocationResource::getUrl('index'),
    ];
}

it('mengarahkan tamu ke halaman /masuk', function () {
    $this->get('/bmn')->assertRedirect('/masuk');
    $this->get(ItemResource::getUrl('index'))->assertRedirect('/masuk');
});

it('membuka daftar dan detail barang untuk pegawai, tetapi bukan menu operator', function () {
    $item = registerItem(createBmnOperator());
    $this->actingAs(createUserWithRole('pegawai'));

    $this->get('/bmn')->assertRedirect(ItemResource::getUrl('index'));
    $this->get(ItemResource::getUrl('index'))->assertOk()->assertSee($item->inventory_code);
    $this->get(ItemResource::getUrl('view', ['record' => $item]))->assertOk()->assertSee('Laptop operasional');
    $this->get(ItemResource::getUrl('edit', ['record' => $item]))->assertForbidden();

    foreach (bmnOperatorOnlyUrls() as $url) {
        $this->get($url)->assertForbidden();
    }
});

it('menyembunyikan nama peminjam dan riwayat pinjaman dari pegawai lain', function () {
    $operator = createBmnOperator();
    $item = registerItem($operator);
    $borrower = createUserWithRole('pegawai', ['name' => 'Rahmat Peminjam']);
    borrowItem($operator, $item, $borrower);

    $this->actingAs(createUserWithRole('pegawai'));

    $this->get(ItemResource::getUrl('view', ['record' => $item]))
        ->assertOk()
        ->assertDontSee('Rahmat Peminjam')
        ->assertSee('Sedang dipinjam sampai');

    expect(LoansRelationManager::canViewForRecord($item, ViewItem::class))->toBeFalse();

    $this->actingAs($operator);
    $this->get(ItemResource::getUrl('view', ['record' => $item]))->assertOk()->assertSee('Rahmat Peminjam');
});

it('menampilkan hanya pinjaman milik pegawai di menu Pinjaman saya', function () {
    $operator = createBmnOperator();
    $me = createUserWithRole('pegawai');
    $mine = borrowItem($operator, registerItem($operator), $me);
    $other = borrowItem($operator, registerItem($operator, ['name' => 'Proyektor']));

    $this->actingAs($me);

    Livewire::test(ListLoans::class)
        ->assertSee('Pinjaman saya')
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$other])
        ->assertTableActionHidden('return', $mine);

    $this->actingAs($operator);

    Livewire::test(ListLoans::class)->assertCanSeeTableRecords([$mine, $other]);
});

it('mewajibkan TOTP bagi Operator BMN', function () {
    $operator = User::factory()->withRole(User::ROLE_BMN_OPERATOR)->create();

    $this->actingAs($operator)->get(BmnOverview::getUrl())->assertRedirect('/bmn/multi-factor-authentication/set-up');
});

it('membuka semua menu untuk Operator BMN dengan TOTP', function () {
    $this->actingAs(createBmnOperator());

    $this->get('/bmn')->assertRedirect(BmnOverview::getUrl());

    foreach ([...bmnOperatorOnlyUrls(), ItemResource::getUrl('index')] as $url) {
        $this->get($url)->assertOk();
    }
});

it('meneruskan label QR ke detail barang setelah login (AC10)', function () {
    $item = registerItem(createBmnOperator());
    $label = route('bmn.items.label', ['code' => $item->inventory_code]);

    expect($label)->toEndWith('/bmn/barang/'.$item->inventory_code);

    $this->get($label)->assertRedirect('/masuk');

    $this->actingAs(createUserWithRole('pegawai'));
    $this->get($label)->assertRedirect(ItemResource::getUrl('view', ['record' => $item]));
    $this->get('/bmn/barang/'.strtolower((string) $item->inventory_code))->assertRedirect(ItemResource::getUrl('view', ['record' => $item]));
    $this->get('/bmn/barang/BMN-99999')->assertNotFound();
});

it('menolak label QR bagi pegawai nonaktif', function () {
    $item = registerItem(createBmnOperator());

    $this->actingAs(createUserWithRole('pegawai', ['is_active' => false]));
    $this->get(route('bmn.items.label', ['code' => $item->inventory_code]))->assertForbidden();
});
