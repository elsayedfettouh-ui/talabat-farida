<?php

namespace App\Livewire;

use App\Cart\Cart;
use App\Catalog\Catalog;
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
        $review = $cart->review($catalog);
        if ($review->notices) {
            $this->dispatch('cart-updated');
        }

        return view('livewire.cart-page', ['review' => $review]);
    }
}
