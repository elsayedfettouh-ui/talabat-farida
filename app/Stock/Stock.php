<?php

namespace App\Stock;

use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;

/**
 * The only way a variant's quantity changes after it is created (D-282, docs/16-reports.md, part 5):
 * each change writes one line of its item card, in the caller's transaction.
 */
final class Stock
{
    /**
     * A new variant's quantity is its opening balance (D-283). Called from ProductVariant's created
     * event, so the form, a merchant's product, the Excel upload and the seeders all write it.
     */
    public static function opening(ProductVariant $variant): void
    {
        StockMovement::query()->create([
            'product_variant_id' => $variant->id,
            'type' => StockMovement::OPENING,
            'qty' => (int) $variant->qty,
            'balance' => (int) $variant->qty,
            'admin_id' => Auth::guard('admin')->id(),
            'merchant_user_id' => Auth::guard('admin')->check() ? null : Auth::guard('merchant')->id(),
        ]);
    }

    /**
     * Locks the variant, then moves it like moveLocked().
     *
     * @param  array{admin_id?: ?int, merchant_user_id?: ?int}  $by
     *
     * @throws StockShort
     */
    public static function move(int $variantId, string $type, int $qty, array $by = [], ?string $reason = null, ?int $merchantOrderId = null): StockMovement
    {
        $variant = ProductVariant::withTrashed()->whereKey($variantId)->lockForUpdate()->firstOrFail();

        return self::moveLocked($variant, $type, $qty, $by, $reason, $merchantOrderId);
    }

    /**
     * Adds $qty (negative takes away) to a variant the caller has locked for update, and writes the line.
     * The quantity never goes below zero.
     *
     * @param  array{admin_id?: ?int, merchant_user_id?: ?int}  $by
     *
     * @throws StockShort
     */
    public static function moveLocked(ProductVariant $variant, string $type, int $qty, array $by = [], ?string $reason = null, ?int $merchantOrderId = null): StockMovement
    {
        $balance = (int) $variant->qty + $qty;
        if ($balance < 0) {
            throw new StockShort((int) $variant->qty);
        }
        $wasOut = (int) $variant->qty < 1;
        $variant->forceFill(['qty' => $balance])->save();
        if ($wasOut && $balance > 0) {
            StockAlerts::back($variant->id);
        }

        return StockMovement::query()->create([
            'product_variant_id' => $variant->id,
            'type' => $type,
            'qty' => $qty,
            'balance' => $balance,
            'reason' => $reason,
            'merchant_order_id' => $merchantOrderId,
            'admin_id' => $by['admin_id'] ?? null,
            'merchant_user_id' => $by['merchant_user_id'] ?? null,
        ]);
    }
}
