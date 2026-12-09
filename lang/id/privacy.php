<?php

/*
| Kebijakan privasi Barito Hub (UU 27/2022 tentang Pelindungan Data Pribadi).
| Angka masa simpan diisi dari Pengaturan > Data saat halaman ditampilkan.
*/

return [
    'title' => 'Kebijakan privasi',
    'link' => 'Kebijakan privasi',
    'intro' => 'Kebijakan ini menjelaskan data pribadi apa yang diproses Barito Hub, untuk apa, berapa lama disimpan, dan bagaimana Anda dapat menggunakan hak Anda sebagai subjek data pribadi sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.',

    'controller_title' => 'Pengendali data',
    'controller' => ':institution, Kementerian Kehutanan, sebagai pengelola Barito Hub.',

    'data_title' => 'Data yang diproses',
    'data' => [
        'Data akun pegawai: nama, NIP, email Google, ID akun Google, unit kerja, dan peran. Diisi oleh administrator atau dari login Google. Barito Hub tidak pernah menerima kata sandi Google Anda.',
        'Catatan login: waktu, metode, hasil, alasan penolakan, dan email dalam bentuk tersamar beserta kode acaknya (hash).',
        'Catatan klik: waktu, layanan dan aplikasi yang dibuka, hasil pemeriksaan akses, asal kunjungan (langsung atau QR), serta akun bila Anda sudah login.',
        'Catatan kejadian (audit keamanan): jenis kejadian, waktu, pelaku, dan hasilnya.',
        'Alamat IP hanya disimpan dalam bentuk hash, bukan alamat aslinya.',
        'Untuk administrator dan operator: kunci verifikasi dua langkah (TOTP) yang disimpan terenkripsi.',
        'Cookie sesi yang diperlukan agar login berjalan. Tidak ada cookie iklan atau analitik pihak ketiga.',
    ],

    'purpose_title' => 'Tujuan dan dasar pemrosesan',
    'purpose' => [
        'Memastikan hanya pegawai terdaftar yang dapat membuka aplikasi internal sesuai peran, unit kerja, dan jaringan kantor.',
        'Menjaga keamanan sistem elektronik sesuai Peraturan BSSN Nomor 4 Tahun 2021, termasuk mendeteksi percobaan login yang mencurigakan.',
        'Menyusun statistik pemakaian layanan untuk perbaikan layanan instansi.',
    ],
    'legal_basis' => 'Dasar pemrosesan adalah pelaksanaan tugas dan kewenangan instansi pemerintah (UU 27/2022 Pasal 20 ayat (2) huruf e). Data tidak dipakai untuk tujuan lain.',

    'location_title' => 'Lokasi dan pihak penerima',
    'location' => 'Data dan cadangannya disimpan di server di Indonesia (PP 71/2019). Data tidak dijual dan tidak dibagikan ke pihak lain, tidak dikirim ke luar negeri, dan tidak diolah dengan kecerdasan buatan. Google hanya dipakai untuk proses login, sesuai kebijakan privasi Google.',

    'retention_title' => 'Masa simpan',
    'retention' => [
        'Catatan klik disimpan :click bulan.',
        'Catatan login disimpan :login bulan.',
        'Catatan kejadian (audit) disimpan :events bulan.',
        'Sebelum dihapus, catatan direkap menjadi jumlah harian tanpa IP. Rekap ini disimpan permanen untuk laporan.',
        'Cadangan (backup) terenkripsi disimpan :backup hari.',
        'Data akun disimpan selama Anda bertugas di instansi. Akun dinonaktifkan saat tidak lagi bertugas, dan penghapusannya dapat diminta.',
    ],

    'security_title' => 'Pengamanan',
    'security' => 'Koneksi memakai HTTPS. Administrator dan operator wajib memakai verifikasi dua langkah. Hak akses dibatasi menurut peran, alamat IP disimpan dalam bentuk hash, cadangan dienkripsi, dan setiap perubahan penting dicatat.',

    'rights_title' => 'Hak Anda',
    'rights' => [
        'Mendapatkan informasi dan salinan data pribadi Anda.',
        'Memperbaiki data yang tidak akurat, misalnya nama, NIP, atau unit kerja.',
        'Meminta penghapusan atau pemusnahan data yang tidak lagi diperlukan, sesuai ketentuan kearsipan dan peraturan yang berlaku.',
        'Mengajukan keberatan atas pemrosesan data Anda.',
    ],
    'rights_how' => 'Ajukan permintaan ke staf IT melalui kontak di bawah. Permintaan ditanggapi sesuai jangka waktu yang diatur dalam UU 27/2022.',

    'breach_title' => 'Bila terjadi kegagalan pelindungan data',
    'breach' => 'Bila terjadi kegagalan pelindungan data pribadi, instansi memberi tahu pegawai yang terdampak secara tertulis paling lambat 3 × 24 jam, berisi data apa yang terungkap, kapan dan bagaimana terjadinya, serta langkah penanganannya.',

    'contact_title' => 'Kontak',
    'contact_fallback' => 'Hubungi staf IT :institution melalui Subbagian Tata Usaha.',

    'updated' => 'Berlaku sejak :date.',
];
