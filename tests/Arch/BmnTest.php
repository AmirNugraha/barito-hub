<?php

/*
|--------------------------------------------------------------------------
| Aturan arsitektur modul BMN
|--------------------------------------------------------------------------
|
| - Modul hanya bergantung pada App\Shared: tidak memakai model atau kelas
|   modul Hub dan Persuratan (juga dijaga ModulesTest).
| - Model BMN hanya dipakai di dalam modul BMN.
| - Satu use case satu Action final; DTO readonly; Policy final.
|
*/

arch('modul BMN tidak memakai model atau kelas modul lain')
    ->expect('App\Modules\Bmn')
    ->not->toUse(['App\Modules\Hub', 'App\Modules\Persuratan']);

arch('model BMN hanya dipakai di dalam modul BMN')
    ->expect('App\Modules\Bmn\Models')
    ->toOnlyBeUsedIn('App\Modules\Bmn');

arch('Action modul BMN berupa kelas final')
    ->expect('App\Modules\Bmn\Actions')
    ->classes()
    ->toBeFinal();

arch('DTO modul BMN berupa kelas readonly')
    ->expect('App\Modules\Bmn\Data')
    ->toBeReadonly();

arch('Policy modul BMN berupa kelas final')
    ->expect('App\Modules\Bmn\Policies')
    ->toBeFinal();

arch('kondisi, status, dan tahap perbaikan berupa enum')
    ->expect('App\Modules\Bmn\Enums')
    ->toBeEnums();
