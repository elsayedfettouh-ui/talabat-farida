<?php

namespace App\Stock;

use RuntimeException;

/** A stock out larger than the quantity on hand; $available is that quantity. */
final class StockShort extends RuntimeException
{
    public function __construct(public readonly int $available)
    {
        parent::__construct(__('stock.short', ['qty' => $available]));
    }
}
