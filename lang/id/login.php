<?php

return [
    'title' => 'Masuk',
    'heading' => 'Masuk ke Barito Hub',
    'intro' => 'Gunakan akun Google yang terdaftar di Barito Hub. Hanya pegawai yang emailnya didaftarkan staf IT yang dapat masuk.',
    'google_button' => 'Masuk dengan Google',
    'google_disabled' => 'Login Google sedang dinonaktifkan. Hubungi staf IT.',
    'privacy' => 'Barito Hub hanya menerima nama dan email dari Google. Kata sandi Google Anda tidak pernah diterima aplikasi ini.',
    'logout' => 'Keluar',
    'logged_in_as' => 'Masuk sebagai :name',
    'admin_panel' => 'Panel admin',
    'throttled' => 'Terlalu banyak percobaan masuk. Silakan coba lagi sebentar lagi.',

    'emergency' => [
        'title' => 'Masuk darurat',
        'intro' => 'Khusus akun administrator darurat, dipakai bila login Google tidak dapat digunakan. Setiap percobaan dicatat.',
        'email' => 'Email',
        'password' => 'Kata sandi',
        'submit' => 'Lanjut',
        'failed' => 'Email atau kata sandi tidak cocok, atau akun ini bukan akun darurat.',
    ],

    'local' => [
        'title' => 'Masuk dengan akun uji',
        'link' => 'Masuk dengan akun uji (khusus lokal)',
        'warning_title' => 'Khusus pengujian di komputer pengembang',
        'warning' => 'Halaman ini hanya ada bila APP_ENV=local dan HUB_LOCAL_LOGIN=true. Akun di bawah adalah akun uji fiktif; akun pegawai sungguhan tidak bisa dimasuki dari sini.',
        'intro' => 'Pilih akun untuk menguji hak akses tiap peran. Peran yang wajib TOTP tetap melewati langkah verifikasi: salin kode di kolom Kode TOTP, lalu tekan Masuk.',
        'current' => 'Saat ini masuk sebagai :name. Memilih akun lain akan mengakhiri sesi ini lebih dulu.',
        'empty' => 'Belum ada akun uji. Jalankan <code>php artisan db:seed --class=DemoUserSeeder</code>, lalu muat ulang halaman ini.',
        'inactive' => 'nonaktif',
        'submit' => 'Masuk',
        'code_hint' => 'Kode TOTP berganti tiap 30 detik dan hanya bisa dipakai sekali. Bila ditolak, muat ulang halaman ini untuk kode baru.',
        'columns' => [
            'account' => 'Akun',
            'role' => 'Peran',
            'unit' => 'Unit kerja',
            'code' => 'Kode TOTP',
            'action' => 'Aksi',
        ],
        'failed' => [
            'not_registered' => 'Akun ini bukan akun uji.',
            'inactive' => 'Akun nonaktif ditolak, sama seperti login Google untuk pegawai nonaktif.',
        ],
    ],

    'two_factor' => [
        'title' => 'Verifikasi dua langkah',
        'intro' => 'Masukkan 6 digit kode dari aplikasi autentikator Anda.',
        'recovery_hint' => 'Tidak dapat membuka aplikasi autentikator? Masukkan salah satu kode pemulihan Anda.',
        'code' => 'Kode verifikasi atau kode pemulihan',
        'submit' => 'Verifikasi',
        'cancel' => 'Batal',
        'invalid' => 'Kode verifikasi salah atau sudah dipakai.',
    ],
];
