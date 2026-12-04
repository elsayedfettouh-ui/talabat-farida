<?php

namespace App\Http\Controllers;

use App\Cart\Cart;
use App\Catalog\Catalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    /** An empty cart, or one with an unavailable line, goes back to the cart. */
    public function __invoke(Catalog $catalog, Cart $cart): View|RedirectResponse
    {
        $review = $cart->review($catalog);
        if ($review->isEmpty() || $review->blocked) {
            return redirect()->route('cart');
        }

        return view('pages.checkout');
    }
}
