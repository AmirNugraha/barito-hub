<?php

/*
|--------------------------------------------------------------------------
| Aturan arsitektur modul Hub
|--------------------------------------------------------------------------
|
| - Satu use case satu kelas Action yang final.
| - DTO (Data) dan DTO katalog bersifat readonly agar tidak berubah diam-diam.
| - Komponen Livewire dan view katalog tidak menjalankan kueri sendiri: data
|   dibaca lewat CatalogRepository dan ditulis lewat Action.
| - DTO katalog tidak bergantung pada model, sehingga URL aplikasi tidak
|   mungkin ikut ke view (AC01).
|
*/

arch('Action modul Hub berupa kelas final')
    ->expect('App\Modules\Hub\Actions')
    ->classes()
    ->toBeFinal();

arch('DTO modul Hub berupa kelas readonly')
    ->expect('App\Modules\Hub\Data')
    ->toBeReadonly();

foreach (['CatalogService', 'CatalogApplication', 'CatalogAnnouncement'] as $dto) {
    arch("DTO katalog {$dto} readonly dan lepas dari model")
        ->expect("App\Modules\Hub\Catalog\{$dto}")
        ->toBeReadonly()
        ->not->toUse(['App\Modules\Hub\Models', 'Illuminate\Database']);
}

arch('Livewire tidak memakai DB atau model secara langsung')
    ->expect('App\Modules\Hub\Livewire')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database\Eloquent', 'App\Modules\Hub\Models']);

arch('Policy modul Hub berupa kelas final')
    ->expect('App\Modules\Hub\Policies')
    ->toBeFinal();
