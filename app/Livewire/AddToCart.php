<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Add to cart" button for in-stock products: one item from a card, or the
 * chosen quantity and variant on the product page (docs/05-storefront.md, part 5; D-132).
 */
class AddToCart extends Component
{
    #[Locked]
    public string $sku = '';

    /** Product page: show the quantity counter next to the button. */
    #[Locked]
    public bool $stepper = false;

    /** @param  ?string  $variant  Another variant of the same product, picked on the product page. */
    public function add(Catalog $catalog, Cart $cart, int $qty = 1, ?string $variant = null): void
    {
        $product = $catalog->find($this->sku);
        if ($product && $variant !== null && $variant !== $this->sku) {
            $product = $product->hasVariant($variant) ? $product->withVariant($variant) : null;
        }
        if (! $product || ! $product->inStock()) {
            $this->dispatch('toast', message: __('store.cart.out', ['name' => $product?->name ?? $this->sku]));

            return;
        }

        $before = $cart->quantity($product->sku);
        $want = $before + max(1, $qty);
        $cart->set($product->sku, min($want, $product->qty));
        $cart->seen($product->sku, $product->price);

        $this->dispatch('cart-updated');
        // For the measurement tools, sent only if the buyer agreed (docs/15-pre-launch.md, part 22.4). No merchant name.
        $added = min($want, $product->qty) - $before;
        if ($added > 0) {
            $this->dispatch('track', name: 'add_to_cart', value: Money::format(Money::toMinor($product->price) * $added),
                items: [['id' => $product->sku, 'name' => $product->name, 'price' => $product->price, 'qty' => $added]]);
        }
        $this->dispatch('toast', message: $want > $product->qty
            ? __('store.cart.limited', ['qty' => $product->qty])
            : __('store.cart.added', ['name' => $product->name]));
    }

    public function render(Catalog $catalog): View
    {
        return view($this->stepper ? 'livewire.add-to-cart-stepper' : 'livewire.add-to-cart', ['product' => $catalog->find($this->sku)]);
    }
}
