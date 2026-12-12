<?php

namespace App\Stock;

use App\Models\ProductVariant;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * A variant's item card between two Cairo days (docs/16-reports.md, part 5.4): the balance before the
 * first day, each movement with the balance after it, the sums in and out, and the balance after the last day.
 */
final class ItemCard
{
    /** @return array{opening: int, rows: Collection<int, StockMovement>, in: int, out: int, closing: int} */
    public static function build(ProductVariant $variant, Carbon $from, Carbon $to): array
    {
        $start = $from->copy()->startOfDay()->utc();
        $end = $to->copy()->endOfDay()->utc();

        $opening = (int) StockMovement::query()->where('product_variant_id', $variant->id)
            ->where('created_at', '<', $start)->orderByDesc('id')->value('balance');
        $rows = StockMovement::query()->where('product_variant_id', $variant->id)
            ->whereBetween('created_at', [$start, $end])
            ->with(['merchantOrder.order:id,number', 'admin:id,name', 'merchantUser:id,name'])
            ->orderBy('id')->get();
        $in = (int) $rows->where('qty', '>', 0)->sum('qty');
        $out = (int) -$rows->where('qty', '<', 0)->sum('qty');

        return ['opening' => $opening, 'rows' => $rows, 'in' => $in, 'out' => $out, 'closing' => $opening + $in - $out];
    }

    /** The "details" cell. The merchant sees "الإدارة" for a super admin, never the name. */
    public static function details(StockMovement $m, bool $forMerchant): string
    {
        $number = $m->merchantOrder?->order?->number;

        return match ($m->type) {
            StockMovement::OPENING => __('stock.details.opening'),
            StockMovement::SALE => __('stock.details.sale', ['number' => $number]),
            StockMovement::CANCEL => __('stock.details.cancel', ['number' => $number]),
            default => trim($m->reason.' ('.self::who($m, $forMerchant).')'),
        };
    }

    private static function who(StockMovement $m, bool $forMerchant): string
    {
        if ($m->merchantUser) {
            return $m->merchantUser->name;
        }

        return $forMerchant || ! $m->admin ? __('stock.details.admin') : $m->admin->name.'، '.__('stock.details.admin');
    }
}
