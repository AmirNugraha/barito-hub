<?php

return [
    'navigation' => 'Pimpinan',

    'dashboard' => [
        'nav' => 'Dashboard pimpinan',
        'title' => 'Dashboard pimpinan',
        'scope_all' => 'Cakupan: semua seksi.',
        'scope_unit' => 'Cakupan: :unit.',
        'scope_none' => 'Akun Anda belum terhubung ke unit kerja, jadi belum ada data yang bisa ditampilkan.',
        'note' => 'Halaman ini hanya-baca dan diperbarui otomatis setiap 60 detik. Jumlah barang BMN adalah posisi saat data diambil; angka lain menurut bulan yang dipilih.',
        'trend' => 'Tren 12 bulan',
        'empty' => 'Belum ada data untuk periode ini.',
    ],

    'filters' => [
        'period' => 'Bulan',
        'unit' => 'Seksi',
        'all_units' => 'Semua seksi',
    ],

    'columns' => [
        'unit' => 'Seksi',
        'service' => 'Layanan',
        'allowed' => 'Diizinkan',
        'denied' => 'Ditolak',
        'total' => 'Jumlah',
        'document_type' => 'Jenis naskah',
        'used' => 'Terpakai',
        'cancelled' => 'Batal',
        'items_active' => 'Barang aktif',
        'items_borrowed' => 'Dipinjam',
        'loans_overdue' => 'Terlambat kembali',
        'items_minor_damage' => 'Rusak ringan',
        'items_major_damage' => 'Rusak berat',
        'items_under_repair' => 'Sedang diperbaiki',
        'repairs_finished' => 'Perbaikan selesai',
        'repair_cost' => 'Biaya perbaikan (Rp)',
    ],

    'sources' => [
        'layanan' => ['title' => 'Pemakaian layanan', 'trend' => 'Klik layanan'],
        'surat' => ['title' => 'Nomor surat', 'trend' => 'Nomor surat terpakai'],
        'bmn' => ['title' => 'BMN', 'trend' => 'Biaya perbaikan BMN (Rp)'],
    ],

    'no_unit' => 'Tanpa login atau tanpa seksi',

    'monthly' => [
        'nav' => 'Laporan bulanan',
        'title' => 'Laporan bulanan per seksi',
        'description' => 'Laporan XLSX dibuat otomatis setiap tanggal 1 pukul 07.00 WITA untuk bulan sebelumnya. Klasifikasi: terbatas.',
        'period' => 'Bulan',
        'scope' => 'Cakupan',
        'scope_all' => 'Rekap balai (semua seksi)',
        'generated_at' => 'Dibuat',
        'generated_by' => 'Oleh',
        'system' => 'Sistem (terjadwal)',
        'size' => 'Ukuran',
        'download' => 'Unduh',
        'regenerate' => 'Buat ulang',
        'regenerate_heading' => 'Buat ulang laporan bulanan',
        'regenerate_help' => 'Berkas lama untuk bulan itu diganti dengan yang baru. Data di modul lain tidak berubah.',
        'regenerated' => 'Laporan :period selesai dibuat (:count berkas).',
        'empty' => 'Belum ada laporan.',
        'file_name' => 'Laporan bulanan :scope :period',
        'info_sheet' => 'Keterangan',
        'info' => [
            'title' => 'Laporan bulanan per seksi',
            'period' => 'Periode',
            'scope' => 'Cakupan',
            'generated_at' => 'Dibuat',
            'classification' => 'Klasifikasi',
            'classification_value' => 'Terbatas: hanya untuk pimpinan sesuai cakupan unit.',
            'note' => 'Catatan',
            'note_value' => 'Jumlah barang BMN adalah posisi saat laporan dibuat; angka lain menurut periode.',
        ],
    ],

    'errors' => [
        'period_not_closed' => 'Laporan hanya bisa dibuat untuk bulan yang sudah lewat.',
        'period_too_old' => 'Laporan hanya bisa dibuat untuk paling lama :months bulan ke belakang.',
        'period_format' => 'Periode harus berformat YYYY-MM.',
    ],

    'console' => [
        'generated' => 'Laporan :period dibuat: :count berkas.',
        'skipped' => 'Laporan :period sudah ada; pakai --force untuk membuat ulang.',
    ],
];
