<?php

use App\Payments\CardPayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Card orders unpaid after 30 minutes are cancelled and their stock comes back (docs/07-payments-shipping.md, part 6).
Artisan::command('orders:expire-payments', function (CardPayments $cards) {
    $this->info($cards->expireDue().' order(s) cancelled.');
})->purpose('Cancel card orders whose payment time ran out');

Schedule::command('orders:expire-payments')->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
