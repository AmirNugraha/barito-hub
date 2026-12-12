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

    /*
    | Cek status aplikasi (F12, S8b): permintaan HTTP dari hosting tiap 5 menit.
    | Hasil dianggap kedaluwarsa setelah fresh_minutes (status tidak ditampilkan),
    | dan baris health_checks dihapus setelah retention_days.
    */
    'health_check' => [
        'timeout' => (int) env('HEALTH_CHECK_TIMEOUT', 5),
        'fresh_minutes' => 15,
        'retention_days' => 30,
    ],

    /*
    |--------------------------------------------------------------------------
    | Masuk dengan akun uji (ADR 0012)
    |--------------------------------------------------------------------------
    |
    | /masuk/uji untuk menguji semua peran tanpa akun Google. Hanya berlaku bila
    | APP_ENV local atau testing; di produksi rutenya tidak didaftarkan sama
    | sekali walaupun nilai ini diisi true.
    |
    */

    'local_login' => [
        'enabled' => (bool) env('HUB_LOCAL_LOGIN', false),
    ],

];
