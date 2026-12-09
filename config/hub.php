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

    /*
    |--------------------------------------------------------------------------
    | HTTPS dan proxy (S3, AC11)
    |--------------------------------------------------------------------------
    |
    | force_https mengalihkan HTTP ke HTTPS (301). Bawaannya aktif di
    | production. trusted_proxies diisi hanya bila hosting berada di balik
    | proxy atau CDN (misalnya "*" atau daftar IP dipisah koma).
    |
    */

    'force_https' => (bool) env('FORCE_HTTPS', env('APP_ENV') === 'production'),

    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    | Disk untuk berkas unggahan (stored_files). Harus disk privat di hosting
    | (bawaan "local" = storage/app/private), tidak disajikan langsung.
    */
    'files_disk' => env('FILES_DISK', 'local'),

];
