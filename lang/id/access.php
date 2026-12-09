<?php

return [
    'title' => 'Akses ditolak',
    'generic' => 'Permintaan Anda tidak dapat diproses. Silakan kembali ke beranda dan coba lagi.',
    'back_home' => 'Kembali ke beranda',
    'back_to_service' => 'Kembali ke :service',
    'login_again' => 'Masuk',
    'help' => 'Butuh bantuan? Hubungi staf IT atau operator layanan.',

    // Hasil pemeriksaan /go (click_logs.result).
    'results' => [
        'allowed' => 'Diizinkan',
        'need_login' => 'Aplikasi ini hanya untuk pegawai. Silakan masuk dengan akun Google kantor Anda.',
        'not_registered' => 'Akun Anda tidak aktif atau belum terdaftar. Hubungi staf IT.',
        'role_denied' => 'Aplikasi ini hanya untuk peran tertentu. Hubungi operator layanan bila Anda memerlukan akses.',
        'unit_denied' => 'Aplikasi ini hanya untuk seksi tertentu. Hubungi operator layanan bila Anda memerlukan akses.',
        'outside_office' => 'Aplikasi ini hanya dapat dibuka dari jaringan kantor BPDAS Barito.',
        'unavailable' => 'Layanan sedang tidak tersedia.',
    ],

    // Label singkat untuk tabel dan statistik.
    'result_labels' => [
        'allowed' => 'Diizinkan',
        'need_login' => 'Perlu login',
        'not_registered' => 'Tidak terdaftar',
        'role_denied' => 'Ditolak (peran)',
        'unit_denied' => 'Ditolak (seksi)',
        'outside_office' => 'Di luar kantor',
        'unavailable' => 'Tidak tersedia',
    ],

    // Penolakan login.
    'login' => [
        'google_disabled' => 'Login Google sedang dinonaktifkan oleh administrator.',
        'google_failed' => 'Login Google dibatalkan atau gagal. Silakan coba lagi.',
        'email_unverified' => 'Email Google Anda belum terverifikasi.',
        'not_registered' => 'Email Anda belum terdaftar, hubungi staf IT.',
        'google_id_mismatch' => 'Akun Google ini tidak cocok dengan akun yang terdaftar. Hubungi staf IT.',
        'inactive' => 'Akun Anda tidak aktif. Hubungi staf IT.',
        'invalid_credentials' => 'Email atau kata sandi tidak cocok.',
        'mfa_invalid' => 'Kode verifikasi salah.',
        'mfa_expired' => 'Waktu verifikasi habis. Silakan masuk kembali.',
    ],
];
