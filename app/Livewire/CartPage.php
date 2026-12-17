<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Orders\ChosenGovernorate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** The cart page: change quantities, remove lines, see the total (part 5). */
class CartPage extends Component
{
    public function increment(Catalog $catalog, Cart $cart, string $sku): void
    {
        $product = $catalog->find($sku);
        $qty = $cart->quantity($sku);
        if ($product && $qty > 0 && $qty < $product->qty) {
            $cart->set($sku, $qty + 1);
            $this->dispatch('cart-updated');
        }
    }

    /** Minus at 1 removes the line. */
    public function decrement(Cart $cart, string $sku): void
    {
        $cart->set($sku, $cart->quantity($sku) - 1);
        $this->dispatch('cart-updated');
    }

    public function remove(Cart $cart, string $sku): void
    {
        $cart->set($sku, 0);
        $this->dispatch('cart-updated');
    }

    public function render(Catalog $catalog, Cart $cart): View
    {
        // Shipping to the governorate chosen on a product page, if any (docs/15-pre-launch.md, part 24.3).
        $review = $cart->review($catalog)->to(ChosenGovernorate::get());
        if ($review->notices) {
            $this->dispatch('cart-updated');
        }

        return view('livewire.cart-page', ['review' => $review]);
    }
}
