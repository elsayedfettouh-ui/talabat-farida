<?php

namespace App\Backups;

use App\Auth\SmsSender;
use App\Mail\BackupAlert;
use App\Support\Digits;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Throwable;

/**
 * A text message to BACKUP_ALERT_PHONE and an email to ALERT_MAIL_TO when the nightly backup
 * goes wrong (D-157, D-190, docs/09-security.md, part 5). Each is tried on its own, so one
 * failing does not stop the other. The technical reason stays in the server log only.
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
        $text = __('backup.alert.'.$what);
        $this->text($text);
        $this->mail($text);
    }

    private function text(string $text): void
    {
        $phone = Digits::phone((string) config('backup.alert_phone'));
        if (! preg_match(Digits::PHONE_PATTERN, $phone)) {
            Log::error('Backup alert not sent: BACKUP_ALERT_PHONE is empty or not a phone number.');

            return;
        }

        try {
            $this->sms->send($phone, $text);
        } catch (Throwable $e) {
            Log::error('Backup alert not sent: '.$e->getMessage());
        }
    }

    private function mail(string $text): void
    {
        $to = trim((string) config('mail.alert_to'));
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            Log::error('Backup alert email not sent: ALERT_MAIL_TO is empty or not an email.');

            return;
        }

        try {
            Mail::to($to)->send(new BackupAlert($text));
        } catch (Throwable $e) {
            Log::error('Backup alert email not sent: '.$e->getMessage());
        }
    }
}
