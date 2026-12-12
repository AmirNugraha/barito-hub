<?php

return [
    'nav' => 'Usulan layanan',
    'title' => 'Usulan layanan',
    'intro' => 'Usulkan layanan atau aplikasi yang perlu ditambahkan ke Barito Hub. Seksi Anda dicatat dari akun. Administrator akan meninjau usulan dan memberi catatan.',
    'form_title' => 'Usulan baru',
    'submit' => 'Kirim usulan',
    'submitted' => 'Usulan terkirim. Status usulan bisa dipantau di halaman ini.',
    'mine' => 'Usulan saya',
    'empty' => 'Anda belum pernah mengirim usulan.',
    'unit' => 'Seksi pengusul',
    'no_unit' => 'Akun Anda belum terhubung ke seksi; usulan tetap bisa dikirim.',
    'sent_at' => 'Dikirim',
    'review_note' => 'Catatan peninjau',

    'status' => [
        'diajukan' => 'Diajukan',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ],

    'attributes' => [
        'title' => 'nama layanan yang diusulkan',
        'description' => 'kebutuhan dan manfaat',
        'reference_url' => 'tautan rujukan',
        'status' => 'keputusan',
        'review_note' => 'catatan',
    ],

    'fields' => [
        'title' => 'Nama layanan yang diusulkan',
        'description' => 'Kebutuhan dan manfaat',
        'description_help' => 'Jelaskan masalah yang ingin diselesaikan dan siapa pemakainya (minimal 20 karakter).',
        'reference_url' => 'Tautan rujukan (opsional)',
        'reference_url_help' => 'Misalnya alamat aplikasi yang sudah ada atau dokumen pendukung.',
    ],

    'admin' => [
        'model' => 'usulan',
        'plural' => 'Usulan layanan',
        'proposer' => 'Pengusul',
        'review' => 'Tinjau',
        'accept' => 'Terima',
        'reject' => 'Tolak',
        'note_help' => 'Wajib diisi bila usulan ditolak. Catatan ini dilihat pengusul.',
        'reviewed' => 'Usulan ditandai :status.',
        'reviewer' => 'Ditinjau oleh',
        'reviewed_at' => 'Waktu tinjauan',
    ],

    'errors' => [
        'too_many' => 'Anda masih punya :max usulan yang belum ditinjau. Tunggu tinjauan sebelum mengirim usulan baru.',
        'already_reviewed' => 'Usulan ini sudah ditinjau.',
    ],
];
