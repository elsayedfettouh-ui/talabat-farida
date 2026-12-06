<?php

namespace App\Cart;

use App\Catalog\Catalog;
use Illuminate\Contracts\Session\Session;

/**
 * Session cart: keeps SKU and quantity per line (docs/05-storefront.md, part 5).
 * Prices and names are always read from the Catalog. The only price kept is
 * the last one the customer saw, used to tell them it changed, never to charge.
 */
final class Cart
{
    private const KEY = 'cart.lines';

    private const SEEN = 'cart.seen';

    public function __construct(private readonly Session $session) {}

    /** @return array<string, int> SKU => quantity */
    public function lines(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->lines());
    }

    public function quantity(string $sku): int
    {
        return $this->lines()[$sku] ?? 0;
    }

    /** Set a line's quantity; zero or less removes the line. */
    public function set(string $sku, int $qty): void
    {
        $lines = $this->lines();
        if ($qty > 0) {
            $lines[$sku] = $qty;
        } else {
            unset($lines[$sku]);
            $this->forgetSeen($sku);
        }
        $this->session->put(self::KEY, $lines);
    }

    public function clear(): void
    {
        $this->session->forget([self::KEY, self::SEEN]);
    }

    /** Remember the price the customer just saw for this SKU. */
    public function seen(string $sku, string $price): void
    {
        $seen = $this->session->get(self::SEEN, []);
        $seen[$sku] = $price;
        $this->session->put(self::SEEN, $seen);
    }

    /**
     * Check every line against the catalog now: current prices, stock and
     * missing products (part 5). Fixes the session and returns what to show.
     */
    public function review(Catalog $catalog): CartReview
    {
        $lines = [];
        $notices = [];
        $total = 0;
        $blocked = false;

        foreach ($this->lines() as $sku => $qty) {
            $sku = (string) $sku;
            $product = $catalog->find($sku);

            if (! $product) {
                $this->set($sku, 0);
                $notices[] = __('store.cart.gone');

                continue;
            }

            $before = $this->session->get(self::SEEN, [])[$sku] ?? null;
            if ($before !== null && $before !== $product->price) {
                $notices[] = __('store.cart.price_changed', ['name' => $product->name]);
            }
            $this->seen($sku, $product->price);

            if (! $product->inStock()) {
                $blocked = true;
                $notices[] = __('store.cart.out_line', ['name' => $product->name]);
            } elseif ($qty > $product->qty) {
                $qty = $product->qty;
                $this->set($sku, $qty);
                $notices[] = __('store.cart.reduced', ['name' => $product->name, 'qty' => $qty]);
            }

            $line = new CartLine($product, $qty);
            $total += $line->totalMinor();
            $lines[] = $line;
        }

        return new CartReview($lines, $notices, $total, $blocked);
    }

    private function forgetSeen(string $sku): void
    {
        $seen = $this->session->get(self::SEEN, []);
        unset($seen[$sku]);
        $this->session->put(self::SEEN, $seen);
    }
}
