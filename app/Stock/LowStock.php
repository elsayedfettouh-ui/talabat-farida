<?php

namespace App\Stock;

use App\Enums\ProductStatus;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;

/**
 * Published variants that ran out or are about to (D-277, D-286, docs/16-reports.md, part 2.4):
 * out at zero, low from 1 to the threshold the super admin sets in the settings (5 by default).
 */
final class LowStock
{
    public const KEY = 'low_stock_threshold';

    public const DEFAULT = 5;

    public static function threshold(): int
    {
        return (int) Setting::read(self::KEY, (string) self::DEFAULT);
    }

    /** The variants, the emptiest first, for one store or all. */
    public static function query(?int $merchantId = null): Builder
    {
        return ProductVariant::query()
            ->where('qty', '<=', self::threshold())
            ->whereHas('product', fn (Builder $q) => $q->where('status', ProductStatus::Approved)
                ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId)))
            ->with(['product.merchant', 'optionValue1', 'optionValue2'])
            ->orderBy('qty')->orderBy('sku');
    }

    /** @return array<int, array{out: int, low: int}> Store id => its counts. */
    public static function counts(): array
    {
        $counts = [];
        foreach (self::query()->get() as $variant) {
            $id = $variant->product->merchant_id;
            $counts[$id] ??= ['out' => 0, 'low' => 0];
            $counts[$id][$variant->qty === 0 ? 'out' : 'low']++;
        }

        return $counts;
    }
}
