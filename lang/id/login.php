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
