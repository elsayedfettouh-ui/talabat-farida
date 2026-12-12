<?php

namespace App\Livewire\Concerns;

use App\Orders\SalesReport;
use Carbon\Carbon;
use Livewire\Attributes\Url;

/**
 * The "from / to" Cairo days of a report, statement or item card (docs/16-reports.md), kept in the address.
 * The current month by default.
 */
trait DateRange
{
    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    protected function mountRange(): void
    {
        [$first, $today] = SalesReport::defaultRange();
        $this->from = SalesReport::day($this->from) ? $this->from : $first;
        $this->to = SalesReport::day($this->to) ? $this->to : $today;
    }

    /** @return array{Carbon, Carbon}|null Null when a day is wrong or "from" comes after "to". */
    protected function range(): ?array
    {
        [$from, $to] = [SalesReport::day($this->from), SalesReport::day($this->to)];

        return $from && $to && $from->lessThanOrEqualTo($to) ? [$from, $to] : null;
    }
}
