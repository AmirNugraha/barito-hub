<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Akun administrator awal (hanya pengembangan lokal)
    |--------------------------------------------------------------------------
    |
    | Dipakai AdminUserSeeder di environment local dan testing. Bila sandi
    | kosong, seeder membuat sandi acak dan menampilkannya sekali di konsol.
    |
    */

    'initial_admin' => [
        'name' => env('INITIAL_ADMIN_NAME', 'Administrator'),
        'email' => env('INITIAL_ADMIN_EMAIL'),
        'password' => env('INITIAL_ADMIN_PASSWORD'),
        'unit_code' => env('INITIAL_ADMIN_UNIT', 'TU'),
    ],

];
