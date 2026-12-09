<?php

return [
    'nav' => 'Pengaturan',
    'title' => 'Pengaturan',
    'save' => 'Simpan pengaturan',
    'saved' => 'Pengaturan disimpan.',
    'no_changes' => 'Tidak ada perubahan.',

    'tabs' => [
        'office_network' => 'Jaringan kantor',
        'access_defaults' => 'Akses bawaan',
        'login' => 'Login',
        'data' => 'Data',
        'identity' => 'Identitas',
    ],

    'office_network' => [
        'intro' => 'Aplikasi "khusus jaringan kantor" hanya dapat dibuka dari alamat IP di bawah ini. Perubahan langsung berlaku.',
        'ddns_host' => 'Nama host DDNS router kantor',
        'ddns_host_help' => 'Dibaca ulang otomatis setiap 5 menit. Kosongkan bila tidak memakai DDNS.',
        'ddns_status' => 'IP terakhir dari DDNS',
        'ddns_never' => 'Belum pernah terbaca',
        'ddns_value' => ':ip (dibaca :time)',
        'manual_networks' => 'Daftar IP/CIDR manual',
        'manual_networks_help' => 'Contoh: 203.0.113.10 atau 203.0.113.0/28. IPv6 didukung.',
        'cidr' => 'IP atau CIDR',
        'label' => 'Keterangan',
        'add_network' => 'Tambah alamat',
        'temporary' => 'IP sementara',
        'temporary_none' => 'Tidak ada IP sementara yang berlaku.',
        'temporary_item' => ':ip (:label), berlaku sampai :until',
        'refresh' => 'Perbarui DDNS sekarang',
        'refreshed' => 'IP DDNS diperbarui: :ip',
        'refresh_unchanged' => 'IP DDNS tidak berubah.',
        'refresh_failed' => 'Nama host DDNS tidak dapat dibaca.',
        'refresh_no_host' => 'Nama host DDNS belum diisi.',
        'add_current_ip' => 'Tambahkan IP saya saat ini',
        'add_current_ip_help' => 'IP Anda sekarang: :ip. Gunakan sebagai cadangan bila DDNS bermasalah.',
        'duration' => 'Masa berlaku',
        'hours' => ':hours jam',
        'temporary_added' => 'IP :ip ditambahkan sampai :until.',
        'remove_temporary' => 'Hapus IP sementara',
        'temporary_removed' => 'IP sementara dihapus.',
        'invalid_cidr' => 'Alamat ":value" bukan IP atau CIDR yang valid.',
        'invalid_host' => 'Nama host DDNS tidak valid.',
        'invalid_ip' => 'Alamat IP tidak valid.',
        'invalid_duration' => 'Masa berlaku harus 1, 8, atau 24 jam.',
    ],

    'access_defaults' => [
        'intro' => 'Dipakai sebagai aturan awal setiap layanan baru. Layanan yang sudah ada tidak berubah.',
        'requires_login' => 'Wajib login',
        'network_scope' => 'Cakupan jaringan',
    ],

    'login' => [
        'google_enabled' => 'Izinkan login Google',
        'google_help' => 'ID dan secret klien Google diatur di berkas .env server, bukan di sini.',
        'two_factor' => 'Verifikasi dua langkah (TOTP) untuk administrator dan operator',
        'two_factor_locked' => 'Wajib, tidak dapat dimatikan.',
        'session_lifetime' => 'Lama sesi tanpa aktivitas (menit)',
    ],

    'data' => [
        'intro' => 'Data mentah yang lebih lama dari batas ini dihapus otomatis setiap malam.',
        'click_log_retention_months' => 'Simpan log klik (bulan)',
        'login_log_retention_months' => 'Simpan log login (bulan)',
        'event_retention_months' => 'Simpan catatan kejadian (bulan)',
        'rollup_note' => 'Sebelum dihapus, log direkap per hari. Rekap harian disimpan permanen untuk laporan. Minimal 3 bulan.',
    ],

    'identity' => [
        'institution_name' => 'Nama instansi',
        'footer_text' => 'Teks kaki halaman',
        'privacy_url' => 'Tautan kebijakan privasi',
        'privacy_url_help' => 'Kosongkan untuk memakai halaman Tentang > Kebijakan privasi bawaan.',
        'support_contact' => 'Kontak staf IT',
        'support_contact_help' => 'Tampil di kebijakan privasi, misalnya nama, email dinas, dan nomor telepon kantor.',
        'privacy_updated_at' => 'Tanggal berlaku kebijakan privasi',
        'logo' => 'Logo instansi',
        'logo_help' => 'PNG, JPG, WebP, atau SVG, maksimal :max KB. SVG dibersihkan otomatis dari skrip.',
    ],
];
