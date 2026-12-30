<?php

namespace App\Orders;

use App\Models\Setting;

/**
 * The emails that hear of every new order and special request, and of a buyer who cancels or asks for a return,
 * set by the super admin in the settings page (docs/14-egypt.md, part 4, D-520, D-521, D-560). Empty: no emails.
 */
final class OrderAlerts
{
    public const KEY = 'order_alert_emails';

    public const MAX = 5;

    /** @return list<string> */
    public static function emails(): array
    {
        return self::split((string) Setting::read(self::KEY, ''));
    }

    /**
     * As typed: commas (Arabic too), semicolons, spaces or lines between them. Each email once.
     *
     * @return list<string>
     */
    public static function split(string $typed): array
    {
        return array_values(array_unique(preg_split('/[\s,،;؛]+/u', mb_strtolower($typed), -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }
}
