<?php

namespace App\Admin;

use App\Enums\MerchantStatus;
use App\Models\Merchant;
use App\Orders\Notify;
use Illuminate\Support\Facades\DB;

/**
 * Approve, reject, suspend and reactivate a merchant (docs/08-admin.md, part 2.3, D-097).
 * The status is checked again on the server; a wrong state throws StaleState and changes nothing.
 * The suspension reason is kept in rejection_reason, which the merchant sees on the status page.
 */
final class MerchantReview
{
    public static function approve(Merchant $merchant): void
    {
        self::move($merchant, MerchantStatus::Pending, MerchantStatus::Approved, 'merchant.approve', null, ['approved_at' => now()]);
    }

    public static function reject(Merchant $merchant, string $reason): void
    {
        self::move($merchant, MerchantStatus::Pending, MerchantStatus::Rejected, 'merchant.reject', $reason);
    }

    public static function suspend(Merchant $merchant, string $reason): void
    {
        self::move($merchant, MerchantStatus::Approved, MerchantStatus::Suspended, 'merchant.suspend', $reason);
    }

    public static function reactivate(Merchant $merchant): void
    {
        self::move($merchant, MerchantStatus::Suspended, MerchantStatus::Approved, 'merchant.reactivate', null);
    }

    private static function move(Merchant $merchant, MerchantStatus $from, MerchantStatus $to, string $action, ?string $reason, array $extra = []): void
    {
        DB::transaction(function () use ($merchant, $from, $to, $action, $reason, $extra) {
            $fresh = Merchant::query()->whereKey($merchant->id)->lockForUpdate()->first();
            if (! $fresh || $fresh->is_owner || $fresh->status !== $from) {
                throw new StaleState;
            }

            $fresh->forceFill(['status' => $to, 'rejection_reason' => $reason] + $extra)->save();
            Audit::record($action, $fresh, ['الحالة' => [__('admin.merchant_status.'.$from->value), __('admin.merchant_status.'.$to->value)]], $reason);
            $merchant->setRawAttributes($fresh->getAttributes(), true);
        });

        // A text to the store's phone; the reason stays on the status page (D-108, D-148).
        app(Notify::class)->toMerchant($merchant, match ($action) {
            'merchant.approve' => 'approved',
            'merchant.reject' => 'rejected',
            'merchant.suspend' => 'suspended',
            default => 'reactivated',
        });
    }
}
