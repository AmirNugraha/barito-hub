<?php

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

/*
|--------------------------------------------------------------------------
| Backup harian Barito Hub (S3, AC12)
|--------------------------------------------------------------------------
|
| Arsip ZIP terenkripsi AES-256 berisi dump database dan disk privat
| (storage/app/private), dibuat pukul 01.00 WITA dan disimpan 30 hari di
| BACKUP_PATH (di server: folder di luar public_html). Email hanya dikirim
| bila backup gagal. Lihat docs/operasional/backup-dan-pemulihan.md.
|
*/

// Jalur memakai DIRECTORY_SEPARATOR agar relative_path cocok juga di Windows (Laragon).
$private = storage_path('app'.DIRECTORY_SEPARATOR.'private');

$notifyTo = array_filter([env('BACKUP_NOTIFICATION_EMAIL')]);
$failureChannels = $notifyTo === [] ? [] : ['mail'];

return [

    'backup' => [

        // Nama folder di disk tujuan: {BACKUP_PATH}/barito-hub/
        'name' => env('BACKUP_NAME', 'barito-hub'),

        'source' => [

            'files' => [
                'include' => [
                    $private,
                ],

                'exclude' => [
                    // Unggahan sementara Livewire dan berkas impor yang sudah diproses.
                    $private.DIRECTORY_SEPARATOR.'livewire-tmp',
                    $private.DIRECTORY_SEPARATOR.'imports',
                ],

                'follow_links' => false,
                'ignore_unreadable_directories' => false,

                // Jalur di dalam arsip relatif terhadap storage/app (private/...).
                'relative_path' => storage_path('app'),
            ],

            'databases' => [
                env('DB_CONNECTION', 'mysql'),
            ],
        ],

        'database_dump_compressor' => null,
        'database_dump_file_timestamp_format' => null,
        'database_dump_filename_base' => 'database',
        'database_dump_file_extension' => '',

        'destination' => [
            'compression_method' => ZipArchive::CM_DEFAULT,
            'compression_level' => 9,
            'filename_prefix' => 'barito-hub-',
            'disks' => ['backups'],
            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        // Kata sandi arsip dari .env; disimpan staf IT di brankas sandi, bukan di repositori.
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),
        'encryption' => 'aes256',

        // Arsip dibuka ulang setelah dibuat untuk memastikan tidak rusak.
        'verify_backup' => true,

        'tries' => 2,
        'retry_delay' => 60,
    ],

    'notifications' => [

        // Email hanya untuk kegagalan. Keberhasilan cukup dicatat di app_events.
        'notifications' => [
            BackupHasFailedNotification::class => $failureChannels,
            UnhealthyBackupWasFoundNotification::class => $failureChannels,
            CleanupHasFailedNotification::class => $failureChannels,
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => Notifiable::class,

        'mail' => [
            'to' => $notifyTo,

            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'noreply@example.com'),
                'name' => env('MAIL_FROM_NAME', 'Barito Hub'),
            ],
        ],

        'slack' => [
            'webhook_url' => '',
            'channel' => null,
            'username' => null,
            'icon' => null,
        ],

        'discord' => [
            'webhook_url' => '',
            'username' => '',
            'avatar_url' => '',
        ],

        'webhook' => [
            'url' => '',
        ],
    ],

    'log_channel' => null,

    'monitor_backups' => [
        [
            'name' => env('BACKUP_NAME', 'barito-hub'),
            'disks' => ['backups'],
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => (int) env('BACKUP_MAX_STORAGE_MB', 5000),
            ],
        ],
    ],

    'cleanup' => [
        'strategy' => DefaultStrategy::class,

        // Semua arsip disimpan 30 hari, lalu dihapus.
        'default_strategy' => [
            'keep_all_backups_for_days' => 30,
            'keep_daily_backups_for_days' => 0,
            'keep_weekly_backups_for_weeks' => 0,
            'keep_monthly_backups_for_months' => 0,
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => (int) env('BACKUP_MAX_STORAGE_MB', 5000),
        ],

        'tries' => 1,
        'retry_delay' => 0,
    ],

];
