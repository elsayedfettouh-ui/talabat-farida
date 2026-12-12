<?php

namespace App\Reports;

/**
 * One cell of a report table, shown by partials/report-table and written by App\Reports\Workbook:
 * ['t' => 'text'|'num'|'money'|'pct', 'v' => the value, 'url' => a link on the page, or null].
 */
final class Cell
{
    public static function text(?string $value, ?string $url = null): array
    {
        return ['t' => 'text', 'v' => $value ?? '', 'url' => $url];
    }

    public static function num(?int $value, ?string $url = null): array
    {
        return ['t' => 'num', 'v' => $value, 'url' => $url];
    }

    /** A stored amount, like "45.000". */
    public static function money(?string $stored): array
    {
        return ['t' => 'money', 'v' => $stored, 'url' => null];
    }

    /** A rate like "10.0", or null with nothing to divide. */
    public static function pct(?string $value): array
    {
        return ['t' => 'pct', 'v' => $value, 'url' => null];
    }
}
