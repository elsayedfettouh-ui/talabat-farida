<?php

use App\Backups\AlertOwner;
use App\Backups\CheckBackup;
use App\Notifications\Inbox;
use App\Stock\StockAlerts;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// The nightly backup (docs/09-security.md, part 5). On staging and production it refuses to
// write a zip without its password, because the files hold merchants' ID papers (D-156).
Artisan::command('backup:nightly', function (AlertOwner $alert) {
    if (app()->environment('staging', 'production') && blank(config('backup.backup.password'))) {
        Log::error('Backup not run: BACKUP_ARCHIVE_PASSWORD is empty.');
        $alert->send('no_password');
        $this->error('BACKUP_ARCHIVE_PASSWORD is empty; no backup was made.');

        return 1;
    }

    return $this->call('backup:run');
})->purpose('Run the nightly encrypted backup');

// Was the database backed up? Run by deploy/backup-check.sh (docs/11-deployment.md, part 12.5, D-519).
// In English: the server's window shows Arabic letters reversed.
Artisan::command('backup:check', function (CheckBackup $check) {
    $this->line('Backup check, '.now('Asia/Riyadh')->format('Y-m-d H:i').' (Riyadh time)');
    $ok = true;
    foreach (config('backup.backup.destination.disks') as $disk) {
        $place = $check->place($disk);
        $ok = $ok && $place['ok'];
        $this->line('');
        $this->line($place['place']);
        foreach ($place['lines'] as $line) {
            $this->line('  '.$line);
        }
    }
    $this->line('');
    $this->line($ok ? '=== BACKUP OK ===' : '=== BACKUP PROBLEM ===');

    return $ok ? 0 : 1;
})->purpose('Check that the database was backed up in the last day');

// In-site notifications are kept 30 days, read or not (docs/15-pre-launch.md, part 9.7, D-253).
Artisan::command('notifications:prune', function () {
    $this->info(Inbox::prune().' notifications deleted.');
    // The nightly run also catches back-in-stock emails the day missed (docs/15-pre-launch.md, part 48).
    $this->info(app(StockAlerts::class)->tell().' back-in-stock emails sent.');
})->purpose('Delete in-site notifications older than 30 days');

$cairo = config('app.display_timezone');
Schedule::command('notifications:prune')->dailyAt('04:00')->timezone($cairo)->withoutOverlapping();
Schedule::command('backup:nightly')->dailyAt('03:00')->timezone($cairo)->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('03:30')->timezone($cairo)->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone($cairo);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
