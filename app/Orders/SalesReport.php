<?php

namespace App\Orders;

use App\Enums\MerchantOrderStatus as S;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\OrderItem;
use App\Support\Amount;
use Carbon\Carbon;

/**
 * The sales reports for both panels (docs/16-reports.md, part 2), between two Cairo days. Each figure
 * counts on the day of its own event, so a past month never changes (D-289):
 *   - orders: shipments placed in the period, and how many of those were cancelled;
 *   - sales, tax, shipping, commission and net: shipments delivered in the period, even if returned later;
 *   - cancelled and returned: shipments cancelled or returned in the period, with their totals.
 * Sums are added in thousandths, never as floats.
 */
final class SalesReport
{
    public const BY = ['merchant', 'day', 'month'];

    public const SALES = ['subtotal', 'tax_total', 'shipping_fee', 'commission_total', 'net'];

    public const MONEY = [...self::SALES, 'cancelled_amount', 'returned_amount', 'returned_net', 'net_after', 'discount', 'shipping_waived'];

    public const COUNTS = ['count', 'cancelled_of_count', 'delivered', 'returned_of_delivered', 'cancelled', 'returned'];

    /** The current month in Cairo days: [first day, today]. @return array{string, string} */
    public static function defaultRange(): array
    {
        $now = now()->display();

        return [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()];
    }

    /** A Y-m-d Cairo day, or null when it is not one. */
    public static function day(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $day = Carbon::createFromFormat('!Y-m-d', $value, config('app.display_timezone'));

        return $day && $day->toDateString() === $value ? $day : null;
    }

    /**
     * One row per merchant (the store first), Cairo day or month, and the totals.
     *
     * @param  string  $by  "merchant", "day" or "month".
     * @return array{rows: list<array<string, mixed>>, sum: array<string, mixed>}
     */
    public static function build(Carbon $from, Carbon $to, string $by = 'merchant', ?int $merchantId = null): array
    {
        [$start, $end] = [$from->copy()->startOfDay()->utc(), $to->copy()->endOfDay()->utc()];
        $parts = MerchantOrder::query()->shownToMerchant()
            ->with(['merchant' => fn ($q) => $q->withTrashed()->select(['id', 'trade_name', 'is_owner', 'deleted_at'])])
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->where(fn ($q) => $q->whereBetween('created_at', [$start, $end])->orWhereBetween('delivered_at', [$start, $end])
                ->orWhereBetween('cancelled_at', [$start, $end])->orWhereBetween('returned_at', [$start, $end]))
            ->get();

        $within = fn (?Carbon $at) => $at !== null && $at->betweenIncluded($start, $end);
        $key = fn (Carbon $at, MerchantOrder $part) => match ($by) {
            'day' => $at->display()->format('Y-m-d'),
            'month' => $at->display()->format('Y-m'),
            default => $part->merchant_id,
        };

        $rows = $merchants = [];
        $row = function ($k) use (&$rows) {
            $rows[$k] ??= array_fill_keys([...self::COUNTS, ...self::MONEY], 0);

            return $k;
        };
        foreach ($parts as $part) {
            $merchants[$part->merchant_id] = $part->merchant;
            if ($within($part->created_at)) {
                $k = $row($key($part->created_at, $part));
                $rows[$k]['count']++;
                $rows[$k]['cancelled_of_count'] += $part->status === S::Cancelled ? 1 : 0;
            }
            if ($within($part->delivered_at) && in_array($part->status, [S::Delivered, S::Returned], true)) {
                $k = $row($key($part->delivered_at, $part));
                $rows[$k]['delivered']++;
                $rows[$k]['returned_of_delivered'] += $part->status === S::Returned ? 1 : 0;
                foreach (['subtotal', 'tax_total', 'shipping_fee', 'commission_total'] as $col) {
                    $rows[$k][$col] += Amount::milli((string) $part->{$col});
                }
                $rows[$k]['net'] += Amount::milli($part->net());
                // The coupons the store paid on these deliveries; the admin sees it only (docs/15-pre-launch.md, part 21.4).
                $rows[$k]['discount'] += Amount::milli((string) ($part->discount ?? '0.000'));
                // And the shipping it did not charge on free shipments (part 23.6).
                $rows[$k]['shipping_waived'] += Amount::milli((string) ($part->shipping_waived ?? '0.000'));
            }
            if ($within($part->cancelled_at) && $part->status === S::Cancelled) {
                $k = $row($key($part->cancelled_at, $part));
                $rows[$k]['cancelled']++;
                $rows[$k]['cancelled_amount'] += Amount::milli((string) $part->total);
            }
            if ($within($part->returned_at) && $part->status === S::Returned) {
                $k = $row($key($part->returned_at, $part));
                $rows[$k]['returned']++;
                $rows[$k]['returned_amount'] += Amount::milli((string) $part->total);
                $rows[$k]['returned_net'] += Amount::milli($part->net());
            }
        }

        $sum = array_fill_keys([...self::COUNTS, ...self::MONEY], 0);
        $out = [];
        foreach ($rows as $k => $r) {
            foreach ($sum as $col => $_) {
                $sum[$col] += $r[$col];
            }
            $out[] = ['key' => $by === 'merchant' ? $merchants[$k] : (string) $k] + self::finish($r);
        }
        usort($out, $by === 'merchant'
            ? fn ($a, $b) => [$b['key']->is_owner, $a['key']->trade_name] <=> [$a['key']->is_owner, $b['key']->trade_name]
            : fn ($a, $b) => $a['key'] <=> $b['key']);

        return ['rows' => $out, 'sum' => self::finish($sum)];
    }

    /**
     * One row per variant sold, cancelled or returned in the period, the largest sales first.
     *
     * @return list<array{variant_id: ?int, product: string, variant: ?string, sku: string, merchant: ?Merchant, sold: int, amount: string, cancelled: int, returned: int}>
     */
    public static function products(Carbon $from, Carbon $to, ?int $merchantId = null): array
    {
        [$start, $end] = [$from->copy()->startOfDay()->utc(), $to->copy()->endOfDay()->utc()];
        $items = OrderItem::query()
            ->join('merchant_orders', 'merchant_orders.id', '=', 'order_items.merchant_order_id')
            ->when($merchantId, fn ($q) => $q->where('merchant_orders.merchant_id', $merchantId))
            ->where(fn ($q) => $q->whereBetween('merchant_orders.delivered_at', [$start, $end])
                ->orWhereBetween('merchant_orders.cancelled_at', [$start, $end])->orWhereBetween('merchant_orders.returned_at', [$start, $end]))
            ->orderBy('order_items.id')
            ->get(['order_items.product_variant_id', 'order_items.product_name', 'order_items.variant_name', 'order_items.sku', 'order_items.qty', 'order_items.line_total', 'order_items.tax_amount',
                'merchant_orders.merchant_id', 'merchant_orders.status as part_status', 'merchant_orders.delivered_at as part_delivered', 'merchant_orders.cancelled_at as part_cancelled', 'merchant_orders.returned_at as part_returned']);

        $within = fn (?string $at) => $at !== null && Carbon::parse($at, 'UTC')->betweenIncluded($start, $end);
        $rows = [];
        foreach ($items as $item) {
            // What a special request brought may not be a store product; its SKU is its own (docs/15-pre-launch.md, part 58.9).
            $id = $item->product_variant_id ?? $item->sku;
            $rows[$id] ??= ['variant_id' => $item->product_variant_id, 'merchant_id' => $item->merchant_id, 'sold' => 0, 'amount' => 0, 'cancelled' => 0, 'returned' => 0];
            // The latest name, as the product may have been renamed.
            $rows[$id] = ['product' => $item->product_name, 'variant' => $item->variant_name, 'sku' => $item->sku] + $rows[$id];
            $status = S::from($item->part_status);
            if ($within($item->part_delivered) && in_array($status, [S::Delivered, S::Returned], true)) {
                $rows[$id]['sold'] += $item->qty;
                // Before tax, like the sales of the other two views (D-291).
                $rows[$id]['amount'] += Amount::milli((string) $item->line_total) - Amount::milli((string) $item->tax_amount);
            }
            if ($within($item->part_cancelled) && $status === S::Cancelled) {
                $rows[$id]['cancelled'] += $item->qty;
            }
            if ($within($item->part_returned) && $status === S::Returned) {
                $rows[$id]['returned'] += $item->qty;
            }
        }

        $merchants = Merchant::withTrashed()->whereIn('id', array_unique(array_column($rows, 'merchant_id')))->get(['id', 'trade_name', 'is_owner'])->keyBy('id');
        usort($rows, fn ($a, $b) => [$b['amount'], $a['sku']] <=> [$a['amount'], $b['sku']]);

        return array_map(fn ($r) => [
            'variant_id' => $r['variant_id'], 'product' => $r['product'], 'variant' => $r['variant'], 'sku' => $r['sku'],
            'merchant' => $merchants->get($r['merchant_id']), 'sold' => $r['sold'], 'amount' => Amount::stored($r['amount']),
            'cancelled' => $r['cancelled'], 'returned' => $r['returned'],
        ], $rows);
    }

    /** Thousandths to stored amounts, the net after returns and the two rates ("10.0", or null with nothing to divide). */
    private static function finish(array $r): array
    {
        $r['net_after'] = $r['net'] - $r['returned_net'];
        foreach (self::MONEY as $col) {
            $r[$col] = Amount::stored($r[$col]);
        }
        $r['cancel_rate'] = $r['count'] > 0 ? number_format($r['cancelled_of_count'] * 100 / $r['count'], 1, '.', '') : null;
        $r['return_rate'] = $r['delivered'] > 0 ? number_format($r['returned_of_delivered'] * 100 / $r['delivered'], 1, '.', '') : null;

        return $r;
    }
}
