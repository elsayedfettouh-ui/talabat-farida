<?php

namespace App\Stock;

use App\Support\Language;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Runs StockAlerts::tell() from the queue; the quantity is read again then (docs/15-pre-launch.md, part 48). */
class TellWaiting implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $variantId) {}

    public function handle(StockAlerts $alerts): void
    {
        Language::in(Language::ARABIC, fn () => $alerts->tell($this->variantId));
    }
}
