<?php

return [
    'status' => [
        'terpakai' => 'Terpakai',
        'batal' => 'Batal',
    ],
    'channel' => [
        'srikandi' => 'SRIKANDI',
        'non_srikandi' => 'Non-SRIKANDI',
    ],
    'attributes' => [
        'document_type_id' => 'jenis naskah',
        'classification_id' => 'klasifikasi',
        'unit_id' => 'seksi pengusul',
        'letter_date' => 'tanggal surat',
        'subject' => 'perihal',
        'recipient' => 'tujuan',
        'signatory' => 'penandatangan',
        'channel' => 'jalur',
        'srikandi_ref' => 'nomor referensi SRIKANDI',
        'cancel_reason' => 'alasan pembatalan',
    ],
    'pattern' => [
        'unknown' => 'Placeholder :placeholder tidak dikenal.',
        'padding' => 'Placeholder :placeholder tidak sah: hanya {urut:N} dengan N 1 sampai :max.',
        'required' => 'Pola nomor wajib memuat :placeholder.',
        'braces' => 'Pola nomor memuat kurung kurawal yang bukan placeholder.',
    ],
    'errors' => [
        'type_inactive' => 'Jenis naskah atau format nomornya tidak aktif.',
        'reference_inactive' => 'Klasifikasi atau seksi pengusul tidak aktif.',
        'already_cancelled' => 'Nomor ini sudah dibatalkan.',
    ],
    'import' => [
        'invalid_code' => 'Baris :line: kode ":code" tidak sah.',
        'missing_name' => 'Baris :line: nama klasifikasi kosong.',
        'missing_parent' => 'Baris :line: induk ":parent" belum ada.',
        'header' => 'Header CSV harus kode,nama atau kode,nama,aktif.',
    ],
];
