<?php

return [

    'brand' => 'Barito Hub',

    'navigation' => [
        'catalog' => 'Katalog',
        'organization' => 'Organisasi',
        'system' => 'Sistem',
    ],

    'unit_types' => [
        'pimpinan' => 'Pimpinan',
        'subbagian' => 'Subbagian',
        'seksi' => 'Seksi',
        'kelompok_fungsional' => 'Kelompok jabatan fungsional',
    ],

    'network_scopes' => [
        'anywhere' => 'Dari mana saja',
        'office_only' => 'Hanya jaringan kantor',
    ],

    'announcement_levels' => [
        'info' => 'Informasi',
        'warning' => 'Peringatan',
        'danger' => 'Penting',
    ],

    'roles' => [
        'pegawai' => 'Pegawai',
        'pimpinan' => 'Pimpinan',
        'operator_layanan' => 'Operator layanan',
        'operator_persuratan' => 'Operator Persuratan',
        'operator_bmn' => 'Operator BMN',
        'administrator' => 'Administrator',
    ],

    'service_icons' => [
        'envelope' => 'Surat',
        'banknotes' => 'Keuangan',
        'user-group' => 'Kepegawaian',
        'computer-desktop' => 'Perangkat',
        'shopping-cart' => 'Pengadaan',
        'globe-asia-australia' => 'Lingkungan dan DAS',
        'document-text' => 'Dokumen',
        'chart-bar' => 'Laporan',
        'map-pin' => 'Peta dan lokasi',
        'academic-cap' => 'Pelatihan',
        'calendar-days' => 'Jadwal',
        'folder' => 'Arsip',
        'cog-6-tooth' => 'Pengaturan',
        'squares-2x2' => 'Umum',
    ],

    'access' => [
        'section' => 'Aturan akses',
        'description' => 'Aturan disimpan sekarang dan diperiksa saat tombol Buka ditekan (pemeriksaan penuh aktif setelah login Google tersedia).',
        'requires_login' => 'Wajib login',
        'network_scope' => 'Cakupan jaringan',
        'allowed_roles' => 'Peran yang diizinkan',
        'allowed_roles_help' => 'Kosongkan agar semua pegawai yang login diizinkan.',
        'allowed_units' => 'Unit kerja yang diizinkan',
        'allowed_units_help' => 'Kosongkan agar semua unit kerja diizinkan.',
        'inherit_access' => 'Ikuti aturan akses layanan',
        'inherit_access_help' => 'Matikan untuk memberi aplikasi ini aturan akses sendiri.',
        'page_title' => 'Aturan akses: :name',
        'nav' => 'Aturan akses',
        'saved' => 'Aturan akses disimpan.',
    ],

    'services' => [
        'model' => 'layanan',
        'plural' => 'Layanan',
        'sections' => [
            'content' => 'Isi layanan',
            'contact' => 'Kontak dan jam layanan',
            'management' => 'Pengelolaan',
            'operators' => 'Operator layanan',
        ],
        'fields' => [
            'name' => 'Nama layanan',
            'slug' => 'Slug (alamat)',
            'slug_help' => 'Dipakai di alamat /layanan/{slug} dan QR code. Mengubahnya membuat QR lama tidak berlaku.',
            'icon' => 'Ikon',
            'short_description' => 'Deskripsi singkat',
            'description' => 'Deskripsi',
            'contact_name' => 'Nama kontak',
            'contact_phone' => 'Telepon kontak',
            'service_hours' => 'Jam layanan',
            'guide_url' => 'Tautan panduan atau SOP',
            'tags' => 'Tag',
            'tags_help' => 'Kata kunci untuk pencarian. Tekan Enter setelah setiap tag.',
            'owner_unit' => 'Unit pemilik',
            'is_featured' => 'Unggulan',
            'is_active' => 'Aktif',
            'sort_order' => 'Urutan',
            'applications_count' => 'Aplikasi',
            'operators' => 'Operator',
            'operators_help' => 'Hanya pengguna aktif dengan peran Operator layanan.',
            'access' => 'Akses',
            'deleted_at' => 'Dihapus',
        ],
        'qr' => [
            'png' => 'QR PNG',
            'svg' => 'QR SVG',
        ],
        'errors' => [
            'operator_role_required' => 'Semua operator harus pengguna aktif dengan peran Operator layanan.',
        ],
    ],

    'applications' => [
        'model' => 'aplikasi',
        'plural' => 'Aplikasi',
        'fields' => [
            'name' => 'Nama aplikasi',
            'slug' => 'Slug',
            'slug_help' => 'Dipakai di alamat /go/{slug}. Kosongkan agar dibuat otomatis dari nama.',
            'description' => 'Deskripsi',
            'url' => 'Alamat aplikasi (URL)',
            'url_help' => 'URL lengkap (https://...) atau jalur di hub (/persuratan). Tidak pernah ditampilkan di katalog.',
            'owner_unit' => 'Pemilik aplikasi',
            'owner_unit_help' => 'Misalnya Kemenkeu atau BKN bila aplikasi milik instansi lain.',
            'is_active' => 'Aktif',
            'access' => 'Akses',
        ],
        'access_inherited' => 'Mengikuti layanan',
        'access_own' => 'Aturan sendiri',
        'errors' => [
            'access_admin_only' => 'Hanya administrator yang boleh mengubah aturan akses aplikasi.',
            'url_format' => 'Alamat harus diawali http://, https://, atau / (jalur di hub).',
        ],
    ],

    'announcements' => [
        'model' => 'pengumuman',
        'plural' => 'Pengumuman',
        'fields' => [
            'title' => 'Judul',
            'body' => 'Isi',
            'service' => 'Layanan',
            'service_help' => 'Kosongkan untuk pengumuman umum di beranda (khusus administrator).',
            'general' => 'Umum (beranda)',
            'level' => 'Tingkat',
            'starts_at' => 'Mulai tampil',
            'ends_at' => 'Selesai tampil',
            'is_active' => 'Aktif',
        ],
        'errors' => [
            'general_admin_only' => 'Pengumuman umum hanya boleh dibuat administrator.',
        ],
    ],

    'users' => [
        'model' => 'pengguna',
        'plural' => 'Pengguna',
        'fields' => [
            'name' => 'Nama',
            'email' => 'Email Google',
            'email_help' => 'Hanya email terdaftar dan aktif yang bisa masuk.',
            'nip' => 'NIP',
            'unit' => 'Unit kerja',
            'roles' => 'Peran',
            'is_active' => 'Aktif',
            'last_login_at' => 'Login terakhir',
        ],
        'errors' => [
            'unknown_role' => 'Peran tidak dikenal.',
            'self_lockout' => 'Anda tidak bisa mencabut peran administrator atau menonaktifkan akun sendiri.',
        ],
        'two_factor' => [
            'column' => '2FA',
            'reset' => 'Reset 2FA',
            'reset_confirm' => 'Pengguna harus mendaftarkan ulang aplikasi autentikator saat masuk berikutnya. Lanjutkan?',
            'reset_done' => 'Verifikasi dua langkah direset.',
        ],
        'import' => [
            'action' => 'Impor CSV',
            'file' => 'Berkas CSV',
            'file_help' => 'Kolom: nama, nip, email, kode_unit. Pemisah koma atau titik koma. Maksimal 1 MB.',
            'sample' => 'Unduh contoh CSV',
            'done' => 'Impor selesai: :created dibuat, :updated diperbarui, :failed gagal.',
            'download_failures' => 'Unduh daftar baris gagal',
            'failures_title' => 'Baris yang gagal',
            'failure_line' => 'Baris :line (:email): :errors',
            'unreadable' => 'Berkas tidak dapat dibaca.',
            'bad_header' => 'Baris pertama harus berisi kolom: :columns.',
            'too_many' => 'Berkas melebihi :max baris. Bagi menjadi beberapa berkas.',
            'unknown_unit' => 'Kode unit ":code" tidak dikenal.',
            'invalid_nip' => 'NIP harus 18 digit angka.',
            'duplicate_email' => 'Email sama dengan baris :line.',
            'duplicate_nip' => 'NIP sama dengan baris :line.',
            'nip_taken' => 'NIP sudah dipakai pegawai lain.',
        ],
    ],

    'audit' => [
        'nav' => 'Log audit',
        'model' => 'catatan audit',
        'plural' => 'Log audit',
        'fields' => [
            'created_at' => 'Waktu',
            'log_name' => 'Jenis',
            'event' => 'Kejadian',
            'subject' => 'Subjek',
            'causer' => 'Oleh',
            'description' => 'Keterangan',
            'changes' => 'Perubahan',
            'old' => 'Sebelum',
            'new' => 'Sesudah',
            'from' => 'Dari tanggal',
            'until' => 'Sampai tanggal',
        ],
        'system' => 'Sistem',
    ],

    'qr_page' => [
        'title' => 'QR code beranda',
        'nav' => 'QR code',
        'description' => 'QR ini mengarah ke beranda Barito Hub dengan penanda ?src=qr, sehingga kunjungan dari poster atau ruang layanan tercatat terpisah.',
        'target' => 'Alamat tujuan',
    ],

    'units' => [
        'model' => 'unit kerja',
        'plural' => 'Unit kerja',
        'fields' => [
            'code' => 'Kode',
            'name' => 'Nama unit',
            'type' => 'Jenis',
            'head' => 'Kepala unit',
            'sees_all_units' => 'Melihat semua unit',
            'is_active' => 'Aktif',
            'sort_order' => 'Urutan',
            'users_count' => 'Jumlah pegawai',
            'created_at' => 'Dibuat',
            'updated_at' => 'Diperbarui',
        ],
        'help' => [
            'code' => 'Dipakai di nomor surat. Sesuaikan dengan kode unit di tata naskah dinas.',
            'sees_all_units' => 'Aktifkan hanya untuk Pimpinan Balai agar dapat melihat rekap semua unit.',
        ],
    ],

    'health' => [
        'column' => 'Cek status',
        'column_help' => 'Cek ketersediaan aplikasi dari hosting tiap 5 menit. Tidak tersedia untuk aplikasi khusus jaringan kantor.',
        'office_only' => 'Cek status tidak bisa dipakai untuk aplikasi khusus jaringan kantor, karena tidak terjangkau dari hosting.',
        'last' => 'Status terakhir',
        'summary' => ':checked aplikasi dicek, :down tidak aktif, :changed berubah status, :pruned hasil lama dihapus.',
    ],

];
