<?php

/*
|--------------------------------------------------------------------------
| Controller tipis
|--------------------------------------------------------------------------
|
| Controller tidak menjalankan kueri atau logika bisnis dengan Eloquent secara
| langsung. Data diambil dan diubah lewat kelas Action (atau kelas kueri) yang
| menerima DTO; controller hanya meneruskan request dan mengembalikan respons.
|
| Catatan: satu expectation per namespace, karena expect([...]) dengan
| beberapa target tidak memeriksa semua target dengan andal.
|
*/

const CONTROLLER_NAMESPACES = [
    'App\Http\Controllers',
    'App\Modules\Hub\Http\Controllers',
    'App\Modules\Persuratan\Http\Controllers',
    'App\Modules\Bmn\Http\Controllers',
];

const FORBIDDEN_IN_CONTROLLERS = [
    'Illuminate\Database\Eloquent',
    'Illuminate\Database\Query',
    'Illuminate\Support\Facades\DB',
    'App\Shared\Models',
    'App\Modules\Hub\Models',
    'App\Modules\Persuratan\Models',
    'App\Modules\Bmn\Models',
];

foreach (CONTROLLER_NAMESPACES as $namespace) {
    arch("controller {$namespace} tidak memakai Eloquent atau model secara langsung")
        ->expect($namespace)
        ->not->toUse(FORBIDDEN_IN_CONTROLLERS);
}
