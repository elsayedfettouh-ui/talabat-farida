<?php

namespace App\Backups;

use App\Auth\SmsSender;
use App\Support\Digits;
use Illuminate\Support\Facades\Log;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Throwable;

/**
 * A text message to BACKUP_ALERT_PHONE when the nightly backup goes wrong (D-157,
 * docs/09-security.md, part 5). The technical reason stays in the server log only.
 */
final class AlertOwner
{
    public const EVENTS = [BackupHasFailed::class, CleanupHasFailed::class, UnhealthyBackupWasFound::class];

    public function __construct(private readonly SmsSender $sms) {}

    public function handle(BackupHasFailed|CleanupHasFailed|UnhealthyBackupWasFound $event): void
    {
        if ($event instanceof UnhealthyBackupWasFound) {
            Log::error('Backup check failed on disk '.$event->diskName.': '.$event->failureMessages->pluck('message')->implode(' '));
            $this->send('stale');

            return;
        }

        Log::error(($event instanceof CleanupHasFailed ? 'Backup cleanup failed: ' : 'Backup failed: ').$event->exception->getMessage());
        $this->send($event instanceof CleanupHasFailed ? 'cleanup' : 'failed');
    }

    /** "failed", "cleanup", "stale" or "no_password". */
    public function send(string $what): void
    {
        $phone = Digits::phone((string) config('backup.alert_phone'));
        if (! preg_match(Digits::PHONE_PATTERN, $phone)) {
            Log::error('Backup alert not sent: BACKUP_ALERT_PHONE is empty or not a phone number.');

            return;
        }

        try {
            $this->sms->send($phone, __('backup.alert.'.$what));
        } catch (Throwable $e) {
            Log::error('Backup alert not sent: '.$e->getMessage());
        }
    }
}
