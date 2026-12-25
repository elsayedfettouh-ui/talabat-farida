<?php

namespace App\Stock;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Runs StockAlerts::tell() from the queue; the quantity is read again then (docs/15-pre-launch.md, part 48). */
class TellWaiting implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $variantId) {}

    public function handle(StockAlerts $alerts): void
    {
        $alerts->tell($this->variantId);
    }
}
