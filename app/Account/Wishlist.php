<?php

namespace App\Account;

use App\Models\Product;
use App\Models\WishlistItem;

/**
 * The signed-in buyer's saved products (docs/15-pre-launch.md, part 31, D-465). Scoped to the request,
 * so every heart on a page asks the database once.
 */
final class Wishlist
{
    /** @var array<int, true>|null */
    private ?array $ids = null;

    public function __construct(private readonly Customer $customer) {}

    public function has(int $productId): bool
    {
        return isset($this->ids()[$productId]);
    }

    public function count(): int
    {
        return count($this->ids());
    }

    /**
     * Adds a product that shows in the store, or removes any saved one.
     *
     * @return bool True when it is saved now.
     */
    public function toggle(int $productId): bool
    {
        $customerId = $this->customer->user()?->id ?? throw new \LogicException('No buyer signed in.');
        $this->ids = null;
        if (WishlistItem::query()->where('customer_id', $customerId)->where('product_id', $productId)->delete() > 0) {
            return false;
        }
        abort_unless(Product::query()->visible()->whereKey($productId)->exists(), 404);
        WishlistItem::query()->insertOrIgnore(['customer_id' => $customerId, 'product_id' => $productId, 'created_at' => now()]);

        return true;
    }

    /** @return array<int, true> */
    private function ids(): array
    {
        if ($this->ids === null) {
            $id = $this->customer->user()?->id;
            $this->ids = $id === null ? [] : array_fill_keys(
                WishlistItem::query()->where('customer_id', $id)->pluck('product_id')->map(fn ($p) => (int) $p)->all(), true);
        }

        return $this->ids;
    }
}
