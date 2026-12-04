<?php

namespace App\Livewire;

use App\Cart\Cart;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/** Header cart link with the item count; refreshes when the cart changes. */
class CartCounter extends Component
{
    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(Cart $cart): View
    {
        return view('livewire.cart-counter', ['count' => $cart->count()]);
    }
}
