<?php

use App\Backups\AlertOwner;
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

$cairo = config('app.display_timezone');
Schedule::command('backup:nightly')->dailyAt('03:00')->timezone($cairo)->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('03:30')->timezone($cairo)->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone($cairo);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
