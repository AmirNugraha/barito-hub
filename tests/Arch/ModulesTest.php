<?php

/*
|--------------------------------------------------------------------------
| Batas modul
|--------------------------------------------------------------------------
|
| Modul tidak boleh memakai kelas modul lain (termasuk modelnya) secara
| langsung. Komunikasi antarmodul hanya lewat interface di App\Shared\Contracts.
| Satu expectation per pasangan namespace agar setiap target benar-benar diperiksa.
|
*/

const MODULES = ['Hub', 'Persuratan', 'Bmn'];

foreach (MODULES as $module) {
    foreach (array_diff(MODULES, [$module]) as $other) {
        arch("modul {$module} tidak memakai model modul {$other}")
            ->expect("App\\Modules\\{$module}")
            ->not->toUse("App\\Modules\\{$other}\\Models");

        arch("modul {$module} tidak memakai kelas modul {$other}")
            ->expect("App\\Modules\\{$module}")
            ->not->toUse("App\\Modules\\{$other}");
    }
}

arch('Shared tidak bergantung pada modul')
    ->expect('App\Shared')
    ->not->toUse('App\Modules');

arch('kontrak bersama berupa interface')
    ->expect('App\Shared\Contracts')
    ->toBeInterfaces();
