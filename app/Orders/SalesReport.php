<?php

namespace App\Orders;

use App\Enums\MerchantOrderStatus;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Support\Amount;
use Illuminate\Support\Carbon;

/**
 * The sales report for both panels (docs/06-orders.md, parts 9 and 10): shipments delivered
 * between two Saudi days, by delivery date. Cancelled and returned shipments are left out,
 * so a return taken in a later month drops out of the month it was delivered in.
 * Sums are added in thousandths, never as floats.
 */
final class SalesReport
{
    public const COLUMNS = ['subtotal', 'tax_total', 'shipping_fee', 'commission_total', 'net'];

    /** The current month in Saudi days: [first day, today]. @return array{string, string} */
    public static function defaultRange(): array
    {
        $now = now()->display();

        return [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()];
    }

    /** A Y-m-d Saudi day, or null when it is not one. */
    public static function day(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $day = Carbon::createFromFormat('!Y-m-d', $value, config('app.display_timezone'));

        return $day && $day->toDateString() === $value ? $day : null;
    }

    /**
     * One row per merchant, and the totals.
     *
     * @return array{rows: list<array{merchant: Merchant, count: int, subtotal: string, tax_total: string, shipping_fee: string, commission_total: string, net: string}>, sum: array<string, int|string>}
     */
    public static function build(Carbon $from, Carbon $to, ?int $merchantId = null): array
    {
        $parts = MerchantOrder::query()
            ->with('merchant:id,trade_name,is_owner,deleted_at')
            ->where('status', MerchantOrderStatus::Delivered)
            ->whereBetween('delivered_at', [$from->copy()->startOfDay()->utc(), $to->copy()->endOfDay()->utc()])
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->get(['id', 'merchant_id', 'subtotal', 'tax_total', 'shipping_fee', 'commission_total', 'total']);

        $rows = [];
        $sum = array_fill_keys(self::COLUMNS, 0) + ['count' => 0];
        foreach ($parts->groupBy('merchant_id') as $group) {
            $row = array_fill_keys(self::COLUMNS, 0);
            foreach ($group as $part) {
                foreach (['subtotal', 'tax_total', 'shipping_fee', 'commission_total'] as $col) {
                    $row[$col] += Amount::milli($part->{$col});
                }
                $row['net'] += Amount::milli($part->net());
            }
            foreach (self::COLUMNS as $col) {
                $sum[$col] += $row[$col];
            }
            $sum['count'] += $group->count();
            $rows[] = ['merchant' => $group->first()->merchant, 'count' => $group->count()] + array_map(Amount::stored(...), $row);
        }

        usort($rows, fn ($a, $b) => [$b['merchant']->is_owner, $a['merchant']->trade_name] <=> [$a['merchant']->is_owner, $b['merchant']->trade_name]);
        foreach (self::COLUMNS as $col) {
            $sum[$col] = Amount::stored($sum[$col]);
        }

        return ['rows' => $rows, 'sum' => $sum];
    }
}
