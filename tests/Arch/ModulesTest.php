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

/*
| Sumber dashboard pimpinan dan laporan bulanan (S8a): tiap modul menyediakan
| angka per seksi lewat kontrak bersama, bukan lewat modelnya.
*/
foreach (['Hub', 'Persuratan', 'Bmn'] as $module) {
    arch("kelas laporan modul {$module} final")
        ->expect("App\Modules\{$module}\Reports")
        ->classes()
        ->toBeFinal();
}

arch('sumber laporan Hub mengimplementasikan kontrak')
    ->expect('App\Modules\Hub\Reports\ServiceUsageSource')
    ->toImplement('App\Shared\Contracts\UnitReportSource');

arch('sumber laporan Persuratan mengimplementasikan kontrak')
    ->expect('App\Modules\Persuratan\Reports\LetterNumberSource')
    ->toImplement('App\Shared\Contracts\UnitReportSource');

arch('sumber laporan BMN mengimplementasikan kontrak')
    ->expect('App\Modules\Bmn\Reports\ItemSource')
    ->toImplement('App\Shared\Contracts\UnitReportSource');

arch('Data bersama berupa DTO readonly')
    ->expect('App\Shared\Data')
    ->toBeReadonly();
