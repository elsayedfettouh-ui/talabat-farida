<?php

namespace App\Reports;

use App\Http\Middleware\AdminCan;
use App\Models\Merchant;
use App\Models\ProductVariant;
use App\Orders\SalesReport;
use App\Payments\Payouts;
use App\Stock\ItemCard;
use App\Stock\LowStock;
use App\Support\Amount;
use Carbon\Carbon;

/**
 * Each report as plain rows of App\Reports\Cell (docs/16-reports.md, parts 2 to 5): the page shows the
 * sales report and the low stock list from these, and every Excel download is written from them.
 * A merchant's tables never carry another store or a store name (D-278).
 *
 * @phpstan-type Table array{title: string, headings: list<string>, rows: list<list<array>>, foot: ?list<array>}
 */
final class Tables
{
    public const VIEWS = ['merchants', 'period', 'products'];

    /**
     * @param  string  $view  "merchants", "period" or "products".
     * @param  string  $by  "day" or "month", for the "period" view.
     * @param  int|null  $merchantId  One store only: always the merchant's own in its panel.
     */
    public static function sales(string $view, string $by, Carbon $from, Carbon $to, ?int $merchantId, bool $forMerchant): array
    {
        $title = __('panel.report.views.'.$view).' — '.self::days($from, $to);
        if ($view === 'products') {
            return self::products($title, $from, $to, $merchantId, $forMerchant);
        }

        $report = SalesReport::build($from, $to, $view === 'merchants' ? 'merchant' : $by, $merchantId);
        $low = $view === 'merchants' ? LowStock::counts() : [];
        $first = $view === 'merchants' ? ($forMerchant ? [] : [__('panel.report.merchant')]) : [__('panel.report.by.'.$by)];
        $columns = $forMerchant ? self::SALES_COLUMNS : [...self::SALES_COLUMNS, 'discount', 'shipping_waived'];
        $headings = [...$first, ...array_map(fn ($c) => __('panel.report.'.$c), $columns)];
        if ($view === 'merchants') {
            array_push($headings, __('stock.low.out'), __('stock.low.low'));
        }

        $rows = [];
        foreach ($report['rows'] as $row) {
            $cells = [];
            if ($view === 'merchants' && ! $forMerchant) {
                $cells[] = Cell::text($row['key']->trade_name);
            } elseif ($view !== 'merchants') {
                $cells[] = Cell::text($row['key']);
            }
            $cells = [...$cells, ...self::salesCells($row, $forMerchant)];
            if ($view === 'merchants') {
                $id = $row['key']->id;
                $url = $forMerchant ? route('merchant.low-stock') : route('admin.low-stock', ['merchant' => $id]);
                array_push($cells, Cell::num($low[$id]['out'] ?? 0, $url), Cell::num($low[$id]['low'] ?? 0, $url));
            }
            $rows[] = $cells;
        }
        // The merchant's own row in the "merchants" view is its total already.
        $foot = null;
        if ($rows && ! ($view === 'merchants' && $forMerchant)) {
            $foot = [Cell::text(__('panel.report.sum')), ...self::salesCells($report['sum'], $forMerchant)];
            if ($view === 'merchants') {
                $shown = array_intersect_key($low, array_flip(array_map(fn ($r) => $r['key']->id, $report['rows'])));
                array_push($foot, Cell::num(array_sum(array_column($shown, 'out'))), Cell::num(array_sum(array_column($shown, 'low'))));
            }
        }

        return ['title' => $title, 'headings' => $headings, 'rows' => $rows, 'foot' => $foot];
    }

    /** The published variants that ran out or are about to, for one store or all. */
    public static function lowStock(?int $merchantId, bool $forMerchant): array
    {
        $headings = [__('stock.product'), __('stock.variant'), __('stock.sku')];
        if (! $forMerchant) {
            $headings[] = __('stock.merchant');
        }
        array_push($headings, __('stock.current'), __('stock.low.state'));

        $rows = [];
        foreach (LowStock::query($merchantId)->get() as $v) {
            $url = route($forMerchant ? 'merchant.stock' : 'admin.stock', $v);
            $cells = [Cell::text($v->product->name), Cell::text($v->label()), Cell::text($v->sku, $url)];
            if (! $forMerchant) {
                $cells[] = Cell::text($v->product->merchant->trade_name);
            }
            array_push($cells, Cell::num($v->qty), Cell::text(__('stock.low.'.($v->qty === 0 ? 'out' : 'low'))));
            $rows[] = $cells;
        }

        return ['title' => __('stock.low.title'), 'headings' => $headings, 'rows' => $rows, 'foot' => null];
    }

    /** A merchant's ledger between two days, for the Excel download. */
    public static function statement(Merchant $merchant, Carbon $from, Carbon $to, bool $forMerchant): array
    {
        $s = Payouts::statement($merchant, $from, $to);
        $you = $forMerchant ? '_you' : '';
        $side = fn (string $stored) => Amount::milli($stored) === 0 ? '' : __('payments.payouts.side.'.(Amount::milli($stored) < 0 ? 'debit' : 'credit').$you);
        $abs = fn (string $stored) => Amount::stored(abs(Amount::milli($stored)));

        $rows = [[Cell::text(''), Cell::text(__('payments.payouts.opening_line')), Cell::money(null), Cell::money(null), Cell::money($abs($s['opening'])), Cell::text($side($s['opening']))]];
        foreach ($s['rows'] as $row) {
            $rows[] = [Cell::text($row['date']), Cell::text(Payouts::details($row, $forMerchant)), Cell::money($row['debit']), Cell::money($row['credit']),
                Cell::money($abs($row['balance'])), Cell::text($side($row['balance']))];
        }

        return [
            'title' => __('payments.payouts.statement').($forMerchant ? '' : ': '.$merchant->trade_name).' — '.self::days($from, $to),
            'headings' => [__('payments.payouts.columns.date'), __('payments.payouts.columns.details'), __('payments.payouts.columns.debit'.$you),
                __('payments.payouts.columns.credit'.$you), __('payments.payouts.columns.balance'), ''],
            'rows' => $rows,
            'foot' => [Cell::text(''), Cell::text(__('payments.payouts.closing_line')), Cell::money($s['debit']), Cell::money($s['credit']),
                Cell::money($abs($s['closing'])), Cell::text($side($s['closing']))],
        ];
    }

    /** A variant's item card between two days, for the Excel download. */
    public static function stockCard(ProductVariant $variant, Carbon $from, Carbon $to, bool $forMerchant): array
    {
        $card = ItemCard::build($variant, $from, $to);
        $rows = [[Cell::text(''), Cell::text(__('stock.opening_line')), Cell::text(''), Cell::num(null), Cell::num(null), Cell::num($card['opening'])]];
        foreach ($card['rows'] as $m) {
            $rows[] = [Cell::text($m->created_at->display()->format('Y-m-d H:i')), Cell::text(__('stock.types.'.$m->type)), Cell::text(ItemCard::details($m, $forMerchant)),
                Cell::num($m->qty > 0 ? $m->qty : null), Cell::num($m->qty < 0 ? -$m->qty : null), Cell::num($m->balance)];
        }

        return [
            'title' => __('stock.title').': '.trim($variant->product->name.' '.$variant->label()).' ('.$variant->sku.') — '.self::days($from, $to),
            'headings' => array_map(fn ($c) => __('stock.columns.'.$c), ['date', 'type', 'details', 'in', 'out', 'balance']),
            'rows' => $rows,
            'foot' => [Cell::text(''), Cell::text(__('stock.closing_line')), Cell::text(''), Cell::num($card['in']), Cell::num($card['out']), Cell::num($card['closing'])],
        ];
    }

    private const SALES_COLUMNS = ['count', 'sales', 'tax', 'shipping', 'commission', 'net', 'cancelled', 'cancelled_amount', 'returned', 'returned_amount', 'net_after', 'cancel_rate', 'return_rate'];

    /** $forMerchant: without the coupons column, which only the admin sees (docs/15-pre-launch.md, part 21.4). */
    private static function salesCells(array $r, bool $forMerchant): array
    {
        $cells = [
            Cell::num($r['count']), Cell::money($r['subtotal']), Cell::money($r['tax_total']), Cell::money($r['shipping_fee']),
            Cell::money($r['commission_total']), Cell::money($r['net']), Cell::num($r['cancelled']), Cell::money($r['cancelled_amount']),
            Cell::num($r['returned']), Cell::money($r['returned_amount']), Cell::money($r['net_after']), Cell::pct($r['cancel_rate']), Cell::pct($r['return_rate']),
        ];

        return $forMerchant ? $cells : [...$cells, Cell::money($r['discount']), Cell::money($r['shipping_waived'])];
    }

    private static function products(string $title, Carbon $from, Carbon $to, ?int $merchantId, bool $forMerchant): array
    {
        $headings = [__('stock.product'), __('stock.variant'), __('stock.sku')];
        if (! $forMerchant) {
            $headings[] = __('stock.merchant');
        }
        array_push($headings, __('panel.report.sold'), __('panel.report.amount'), __('panel.report.cancelled_qty'), __('panel.report.returned_qty'));

        $rows = [];
        foreach (SalesReport::products($from, $to, $merchantId) as $r) {
            // In the admin panel the item card opens only for whoever may see that product (docs/08-admin.md, part 6.1, D-509).
            $open = $forMerchant || AdminCan::may($r['merchant']?->is_owner ? 'store' : 'review');
            $url = $open && $r['variant_id'] ? route($forMerchant ? 'merchant.stock' : 'admin.stock', $r['variant_id']) : null;
            $cells = [Cell::text($r['product']), Cell::text($r['variant']), Cell::text($r['sku'], $url)];
            if (! $forMerchant) {
                $cells[] = Cell::text($r['merchant']?->trade_name);
            }
            array_push($cells, Cell::num($r['sold']), Cell::money($r['amount']), Cell::num($r['cancelled']), Cell::num($r['returned']));
            $rows[] = $cells;
        }

        return ['title' => $title, 'headings' => $headings, 'rows' => $rows, 'foot' => null];
    }

    private static function days(Carbon $from, Carbon $to): string
    {
        return __('panel.report.from').' '.$from->toDateString().' '.__('panel.report.to').' '.$to->toDateString();
    }
}
