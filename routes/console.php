<?php

use App\Backups\AlertOwner;
use App\Payments\CardPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Card orders unpaid after 30 minutes are cancelled and their stock comes back (docs/07-payments-shipping.md, part 6).
Artisan::command('orders:expire-payments', function (CardPayments $cards) {
    $this->info($cards->expireDue().' order(s) cancelled.');
})->purpose('Cancel card orders whose payment time ran out');

Schedule::command('orders:expire-payments')->everyMinute()->withoutOverlapping();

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

$riyadh = config('app.display_timezone');
Schedule::command('backup:nightly')->dailyAt('03:00')->timezone($riyadh)->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('03:30')->timezone($riyadh)->withoutOverlapping();
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone($riyadh);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
