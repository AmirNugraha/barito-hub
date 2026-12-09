<?php

return [
    'check' => 'Pemeriksaan',
    'status' => 'Status',
    'detail' => 'Keterangan',
    'failed' => 'GAGAL',
    'writable' => 'bisa ditulis',
    'no_backup' => 'Belum ada arsip backup.',
    'backup_old' => 'Backup terakhir :date, lebih dari 26 jam lalu.',
    'backup_unencrypted' => 'BACKUP_ARCHIVE_PASSWORD kosong: arsip tidak terenkripsi.',
    'backup_ok' => 'terakhir :date (:size MB), terenkripsi',
    'cron_stale' => 'schedule:run tidak berjalan dalam 5 menit terakhir (terakhir: :at).',
    'cron_ok' => 'terakhir :at',
    'queue_problem' => ':stuck tugas tertahan lebih dari 10 menit, :failed tugas gagal dalam 24 jam.',
    'queue_ok' => 'tidak ada tugas tertahan atau gagal',
    'rollup_stale' => 'Rekap :name terakhir :date.',
    'rollup_ok' => 'rekap harian terbaru',
    'debug_on' => 'APP_DEBUG menyala di production.',
    'debug_local' => 'menyala (lokal)',
    'debug_off' => 'mati',
];
