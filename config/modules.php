<?php

use App\Modules\Bmn\BmnServiceProvider;
use App\Modules\Hub\HubServiceProvider;
use App\Modules\Persuratan\PersuratanServiceProvider;

/*
|--------------------------------------------------------------------------
| Modul Barito Hub
|--------------------------------------------------------------------------
|
| Setiap modul punya service provider sendiri. Modul yang dinonaktifkan tidak
| didaftarkan sama sekali: rute, panel, migrasi, dan listener-nya tidak dimuat.
| Modul hub adalah inti aplikasi dan sebaiknya selalu aktif.
|
*/

return [

    'hub' => [
        'enabled' => (bool) env('MODULE_HUB_ENABLED', true),
        'provider' => HubServiceProvider::class,
    ],

    'persuratan' => [
        'enabled' => (bool) env('MODULE_PERSURATAN_ENABLED', true),
        'provider' => PersuratanServiceProvider::class,
    ],

    'bmn' => [
        'enabled' => (bool) env('MODULE_BMN_ENABLED', true),
        'provider' => BmnServiceProvider::class,
    ],

];
