<?php

/*
|--------------------------------------------------------------------------
| Aturan arsitektur modul Persuratan
|--------------------------------------------------------------------------
|
| - Modul hanya bergantung pada App\Shared: tidak memakai model atau kelas
|   modul Hub dan BMN (juga dijaga ModulesTest untuk semua pasangan modul).
| - Model Persuratan hanya dipakai di dalam modulnya sendiri.
| - Satu use case satu Action final; DTO readonly; Policy final.
| - Formatter nomor murni (tanpa database), sehingga pola bisa diuji lepas.
|
*/

arch('modul Persuratan tidak memakai model atau kelas modul lain')
    ->expect('App\Modules\Persuratan')
    ->not->toUse(['App\Modules\Hub', 'App\Modules\Bmn']);

arch('model Persuratan hanya dipakai di dalam modul Persuratan')
    ->expect('App\Modules\Persuratan\Models')
    ->toOnlyBeUsedIn('App\Modules\Persuratan');

arch('Action modul Persuratan berupa kelas final')
    ->expect('App\Modules\Persuratan\Actions')
    ->classes()
    ->toBeFinal();

arch('DTO modul Persuratan berupa kelas readonly')
    ->expect('App\Modules\Persuratan\Data')
    ->toBeReadonly();

arch('Policy modul Persuratan berupa kelas final')
    ->expect('App\Modules\Persuratan\Policies')
    ->toBeFinal();

arch('formatter nomor tidak menyentuh database atau model')
    ->expect('App\Modules\Persuratan\Numbering')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database', 'App\Modules\Persuratan\Models']);

arch('status dan jalur berupa enum')
    ->expect('App\Modules\Persuratan\Enums')
    ->toBeEnums();
