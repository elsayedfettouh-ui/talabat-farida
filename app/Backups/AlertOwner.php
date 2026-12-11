<?php

namespace App\Backups;

use App\Mail\BackupAlert;
use App\Notifications\Inbox;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Throwable;

/**
 * An email to ALERT_MAIL_TO when the nightly backup goes wrong (D-157, D-190, D-225,
 * docs/09-security.md, part 5). The technical reason stays in the server log only.
 */
final class AlertOwner
{
    public const EVENTS = [BackupHasFailed::class, CleanupHasFailed::class, UnhealthyBackupWasFound::class];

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
        $this->mail(__('backup.alert.'.$what));
        // And a notification for every admin account (docs/15-pre-launch.md, part 9.2).
        app(Inbox::class)->admins('backup.alert.'.$what, [], route('admin.home', absolute: false));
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
