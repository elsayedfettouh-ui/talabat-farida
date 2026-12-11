<?php

namespace App\Admin;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Models\Product;
use App\Models\ProductRevision;
use App\Models\ProductVariant;
use App\Notifications\Inbox;
use App\Orders\Notify;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Review of merchant products and their edits (docs/08-admin.md, parts 2.5, 2.6 and 4).
 * Every method checks the state again on the server and throws StaleState if it moved.
 * The owner's own products never pass through here (D-052).
 */
final class ProductReview
{
    public static function approve(Product $product, Commission $commission): void
    {
        self::move($product, ProductStatus::Pending, ProductStatus::Approved, 'product.approve', null, [
            'approved_at' => now(),
            'commission_type' => $commission->type,
            'commission_value' => $commission->value,
        ], [__('admin.commission') => [null, Commission::text($commission->type, $commission->value)]]);
    }

    public static function reject(Product $product, string $reason): void
    {
        self::move($product, ProductStatus::Pending, ProductStatus::Rejected, 'product.reject', $reason);
    }

    public static function suspend(Product $product, string $reason): void
    {
        self::move($product, ProductStatus::Approved, ProductStatus::Suspended, 'product.suspend', $reason);
    }

    public static function reactivate(Product $product): void
    {
        self::move($product, ProductStatus::Suspended, ProductStatus::Approved, 'product.reactivate', null);
    }

    public static function setCommission(Product $product, Commission $commission): void
    {
        DB::transaction(function () use ($product, $commission) {
            $fresh = self::lock($product);
            if (! in_array($fresh->status, [ProductStatus::Approved, ProductStatus::Suspended], true)) {
                throw new StaleState;
            }
            $change = self::commissionChange($fresh, $commission);
            if ($change) {
                $fresh->forceFill(['commission_type' => $commission->type, 'commission_value' => $commission->value])->save();
                Audit::record('product.commission', $fresh, $change);
            }
            $product->setRawAttributes($fresh->getAttributes(), true);
        });
    }

    /** Copy the waiting edit onto the product (D-057), keeping or changing the commission (D-099). */
    public static function approveRevision(ProductRevision $revision, Commission $commission): void
    {
        $removed = DB::transaction(function () use ($revision, $commission) {
            // The product first, then the edit: the same order as the merchant's save (docs/13-merchant.md, part 3.4).
            $product = self::lock($revision->product ?? throw new StaleState);
            $fresh = self::lockRevision($revision);
            self::checkSkus($product, $fresh->data);

            $diff = ProductData::diff(ProductData::from($product), $fresh->data);
            $changes = ProductData::logChanges($diff) + self::commissionChange($product, $commission);
            $removed = ProductData::apply($product, $fresh->data);
            $product->forceFill(['commission_type' => $commission->type, 'commission_value' => $commission->value])->save();

            $fresh->forceFill(['status' => ReviewStatus::Approved, 'reviewed_by' => Auth::guard('admin')->id(), 'reviewed_at' => now()])->save();
            Audit::record('revision.approve', $product, $changes);

            return $removed;
        });

        self::deleteFiles($removed);
        self::tell($revision->product()->first(), 'revision_approved');
    }

    /** The approved version stays as it is; images uploaded only for this edit are deleted. */
    public static function rejectRevision(ProductRevision $revision, string $reason): void
    {
        $unused = DB::transaction(function () use ($revision, $reason) {
            self::lock($revision->product ?? throw new StaleState);
            $fresh = self::lockRevision($revision);
            $fresh->forceFill([
                'status' => ReviewStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => Auth::guard('admin')->id(),
                'reviewed_at' => now(),
            ])->save();
            Audit::record('revision.reject', $fresh->product, null, $reason);

            return collect($fresh->data['images'] ?? [])->whereNull('id')->pluck('path')->all();
        });

        self::deleteFiles($unused);
        self::tell($revision->product()->first(), 'revision_rejected');
    }

    /** Delete image files that no product row points at any more. Demo drawings are not files. */
    public static function deleteFiles(array $paths): void
    {
        $paths = array_filter($paths, fn ($p) => str_starts_with($p, 'products/'));
        if ($paths) {
            Storage::disk('public')->delete(array_values($paths));
        }
    }

    private static function move(Product $product, ProductStatus $from, ProductStatus $to, string $action, ?string $reason, array $extra = [], ?array $changes = null): void
    {
        DB::transaction(function () use ($product, $from, $to, $action, $reason, $extra, $changes) {
            $fresh = self::lock($product);
            if ($fresh->status !== $from) {
                throw new StaleState;
            }
            $fresh->forceFill(['status' => $to, 'rejection_reason' => $reason] + $extra)->save();
            Audit::record($action, $fresh, [__('admin.status') => [__('admin.product_status.'.$from->value), __('admin.product_status.'.$to->value)]] + ($changes ?? []), $reason);
            $product->setRawAttributes($fresh->getAttributes(), true);
        });

        // A text to the merchant for approve, reject and suspend (D-108, D-148); coming back
        // shows in the panel's notifications only (docs/15-pre-launch.md, part 9.2).
        $event = ['product.approve' => 'product_approved', 'product.reject' => 'product_rejected', 'product.suspend' => 'product_suspended', 'product.reactivate' => 'product_reactivated'][$action] ?? null;
        if ($event) {
            self::tell($product, $event);
        }
    }

    private static function tell(Product $product, string $event): void
    {
        $merchant = $product->merchant()->first();
        if (! $merchant || $merchant->is_owner) {
            return;
        }
        if ($event === 'product_reactivated') {
            app(Inbox::class)->merchantDecision($merchant, $event, ['name' => $product->name], $product->id);
        } else {
            app(Notify::class)->toMerchant($merchant, $event, ['name' => $product->name], $product->id);
        }
    }

    private static function lockRevision(ProductRevision $revision): ProductRevision
    {
        $fresh = ProductRevision::query()->whereKey($revision->id)->lockForUpdate()->first();
        if (! $fresh || $fresh->status !== ReviewStatus::Pending) {
            throw new StaleState;
        }

        return $fresh;
    }

    /** A SKU in the edit that another variant took in the meantime blocks the approval (docs/13-merchant.md, part 3.4). */
    private static function checkSkus(Product $product, array $data): void
    {
        $kept = collect($data['variants'])->pluck('id')->filter()->all();
        foreach ($data['variants'] as $variant) {
            $taken = ProductVariant::withTrashed()->where('sku', $variant['sku'])->whereNotIn('id', $kept ?: [0])->exists();
            if ($taken) {
                throw new StaleState(__('admin.revision.sku_taken', ['sku' => $variant['sku']]));
            }
        }
    }

    private static function lock(Product $product): Product
    {
        $fresh = Product::query()->with('merchant')->whereKey($product->id)->lockForUpdate()->first();
        if (! $fresh || $fresh->merchant->is_owner) {
            throw new StaleState;
        }

        return $fresh;
    }

    private static function commissionChange(Product $product, Commission $commission): array
    {
        $before = Commission::text($product->commission_type, $product->commission_value);
        $after = Commission::text($commission->type, $commission->value);

        return $before === $after ? [] : [__('admin.commission') => [$before, $after]];
    }
}
