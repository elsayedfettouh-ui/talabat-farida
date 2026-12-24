<?php

use App\Backups\KeepBackups;
use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;

/*
 * Nightly backup (docs/09-security.md, part 5): the database and the uploaded files,
 * an AES-256 zip (D-156), kept 14 days (D-153) on the BACKUP_DISK disk (D-154), or on several
 * disks with a comma between them, the server's first (D-518).
 * The .env file and the code are not in it (D-155).
 */
$disks = array_values(array_filter(array_map('trim', explode(',', (string) env('BACKUP_DISK', 'local-backups')))));

return [

    'backup' => [
        // Fixed and in English letters: it is the folder name on the backup disk.
        'name' => 'talabat-farida',

        'source' => [
            'files' => [
                // One separator style, so the paths inside the zip come out relative on Windows too.
                'include' => [
                    storage_path('app'.DIRECTORY_SEPARATOR.'public'),
                    storage_path('app'.DIRECTORY_SEPARATOR.'private'),
                ],

                // Livewire's half-finished uploads are not kept.
                'exclude' => [
                    storage_path('app'.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'livewire-tmp'),
                    storage_path('app'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR.'livewire-tmp'),
                ],

                'follow_links' => false,

                'ignore_unreadable_directories' => false,

                // Inside the zip: public/... and private/...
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

            'filename_prefix' => '',

            'disks' => $disks,

            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        // Empty means no encryption; the nightly command refuses that on staging and production.
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),

        'encryption' => 'aes256',

        // Open the zip again after writing it, so a broken file is caught the same night.
        'verify_backup' => true,

        'tries' => 1,

        'retry_delay' => 0,
    ],

    /*
     * No mail: failures send a text message instead (D-157, App\Backups\AlertOwner).
     */
    'notifications' => [
        'notifications' => [
            BackupHasFailedNotification::class => [],
            UnhealthyBackupWasFoundNotification::class => [],
            CleanupHasFailedNotification::class => [],
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => Notifiable::class,

        'mail' => [
            // Not used (no mail channel above), but the package checks these are addresses.
            'to' => 'backups@example.com',

            'from' => [
                'address' => 'backups@example.com',
                'name' => 'Talabat Farida',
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

    // The morning check: the newest backup must be under a day old.
    'monitor_backups' => [
        [
            'name' => 'talabat-farida',
            'disks' => $disks,
            'health_checks' => [
                MaximumAgeInDays::class => 1,
            ],
        ],
    ],

    // Keep every backup for 14 days, nothing older (D-153); the newest one only on the server when there is a copy outside it (D-518).
    'cleanup' => [
        'strategy' => KeepBackups::class,

        'default_strategy' => [
            'keep_all_backups_for_days' => 14,
            'keep_daily_backups_for_days' => 0,
            'keep_weekly_backups_for_weeks' => 0,
            'keep_monthly_backups_for_months' => 0,
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => null,
        ],

        'tries' => 1,

        'retry_delay' => 0,
    ],

];
