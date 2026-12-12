<?php

use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Hub\Filament\Resources\Announcements\AnnouncementResource;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Resources\Units\UnitResource;
use App\Modules\Hub\Filament\Resources\Users\UserResource;
use App\Modules\Hub\Models\Announcement;
use App\Modules\Hub\Models\MonthlyReport;
use App\Modules\Hub\Models\Service;
use App\Modules\Persuratan\Filament\Resources\Templates\TemplateResource;
use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Database\PublicIdColumn;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\PublicId;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| ADR 0011: URL record di panel dan rute unduh memakai ULID (public_id),
| bukan ID angka yang berurutan dan mudah ditebak.
*/

beforeEach(function () {
    seedReferenceData();
});

it('mengisi public_id berupa ULID huruf kecil saat record dibuat', function () {
    $records = [
        User::factory()->create(),
        Unit::factory()->create(),
        Service::factory()->create(),
        Announcement::factory()->create(),
    ];

    foreach ($records as $record) {
        expect(PublicId::isValid($record->public_id))->toBeTrue()
            ->and($record->getRouteKey())->toBe($record->public_id);
    }

    expect(collect($records)->pluck('public_id')->unique())->toHaveCount(4);
});

it('tidak bisa diisi lewat formulir dan tidak berubah setelah dibuat', function () {
    $service = Service::factory()->create();
    $original = $service->public_id;

    $service->fill(['public_id' => PublicId::generate(), 'name' => 'Nama baru'])->save();
    expect($service->fresh()->public_id)->toBe($original);

    $service->public_id = PublicId::generate();
    $service->save();
    expect($service->fresh())->public_id->toBe($original)->name->toBe('Nama baru');
});

it('memakai ULID di URL panel dan menolak ID angka', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(createAdministrator());
    $service = Service::factory()->create();
    $announcement = Announcement::factory()->create();
    $unit = Unit::query()->where('code', 'PK')->sole();
    $user = User::factory()->create();

    $urls = [
        ServiceResource::getUrl('edit', ['record' => $service]) => [$service, '/admin/services/%s/edit'],
        ServiceResource::getUrl('access', ['record' => $service]) => [$service, '/admin/services/%s/aturan-akses'],
        AnnouncementResource::getUrl('edit', ['record' => $announcement]) => [$announcement, '/admin/announcements/%s/edit'],
        UnitResource::getUrl('edit', ['record' => $unit]) => [$unit, '/admin/units/%s/edit'],
        UserResource::getUrl('edit', ['record' => $user]) => [$user, '/admin/users/%s/edit'],
    ];

    foreach ($urls as $url => [$record, $pattern]) {
        expect($url)->toEndWith(sprintf($pattern, $record->public_id));
        $this->get($url)->assertOk();
        $this->get(sprintf($pattern, $record->id))->assertNotFound();
    }
});

it('memakai ULID di URL barang dan template', function () {
    seedBmn();
    $operator = createBmnOperator();
    $item = registerItem($operator);

    Filament::setCurrentPanel('bmn');
    $this->actingAs($operator)->get(ItemResource::getUrl('view', ['record' => $item]))->assertOk();
    $this->get('/bmn/items/'.$item->id)->assertNotFound();

    seedPersuratan();
    $letterOperator = createLetterOperator();
    $template = createTemplate($letterOperator);

    Filament::setCurrentPanel('persuratan');
    expect(TemplateResource::getUrl('edit', ['record' => $template]))->toEndWith('/persuratan/templates/'.$template->public_id.'/edit');
    $this->actingAs($letterOperator)->get('/persuratan/templates/'.$template->id.'/edit')->assertNotFound();
    expect(PublicId::isValid(TemplateVersion::query()->where('template_id', $template->id)->sole()->public_id))->toBeTrue();
});

it('menolak ID angka di rute unduh walau tautannya bertanda tangan', function () {
    $operator = createLetterOperator();
    $template = createTemplate($operator);

    $this->actingAs($operator)
        ->get(signedRoute('persuratan.templates.download', ['template' => (string) $template->id]))
        ->assertNotFound();
});

it('menolak ID angka di halaman cetak label', function () {
    seedBmn();
    $operator = createBmnOperator();
    $item = registerItem($operator);

    $this->actingAs($operator)->get(route('bmn.labels.print', ['items' => (string) $item->id]))->assertSessionHasErrors('items');
    $this->get(route('bmn.labels.print', ['items' => $item->public_id]))->assertOk()->assertSee((string) $item->inventory_code);
});

it('mengisi record lama saat kolom ditambahkan, lalu bisa di-rollback', function () {
    Schema::create('public_id_probe', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
    });
    DB::table('public_id_probe')->insert([['name' => 'a'], ['name' => 'b'], ['name' => 'c']]);

    PublicIdColumn::add('public_id_probe');

    $ids = DB::table('public_id_probe')->pluck('public_id');
    expect($ids)->toHaveCount(3)
        ->and($ids->unique())->toHaveCount(3)
        ->and($ids->every(fn (string $id): bool => PublicId::isValid($id)))->toBeTrue()
        ->and(fn () => DB::table('public_id_probe')->insert(['name' => 'tanpa id']))->toThrow(QueryException::class)
        ->and(fn () => DB::table('public_id_probe')->insert(['name' => 'ganda', 'public_id' => $ids[0]]))->toThrow(UniqueConstraintViolationException::class);

    PublicIdColumn::drop('public_id_probe');
    expect(Schema::hasColumn('public_id_probe', 'public_id'))->toBeFalse();

    Schema::drop('public_id_probe');
});

it('punya public_id di semua tabel yang tampil di URL', function (string $table) {
    expect(Schema::hasColumn($table, 'public_id'))->toBeTrue();
})->with(['users', 'units', 'services', 'announcements', 'monthly_reports', 'surat_templates', 'surat_template_versions', 'bmn_items']);

it('mengenali pola ULID', function (string $value, bool $valid) {
    expect(PublicId::isValid($value))->toBe($valid);
})->with([
    'ULID baru' => [PublicId::generate(), true],
    'ID angka' => ['42', false],
    'huruf besar' => [strtoupper(PublicId::generate()), false],
    'huruf terlarang (i, l, o, u)' => ['01hzzzzzzzzzzzzzzzzzzzzzzi', false],
    'terlalu pendek' => ['01hzzz', false],
]);

it('mengganti nilai bukan ULID dengan string kosong saat mencari record', function () {
    expect(MonthlyReport::query()->wherePublicId('bukan-ulid')->toRawSql())->toContain("''");
});
