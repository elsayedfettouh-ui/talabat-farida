<?php

namespace App\Http\Controllers;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Support\Money;
use App\Support\Tracking;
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

        // "Began checkout" for the measurement tools (docs/15-pre-launch.md, part 22.4).
        $lines = [];
        foreach ($review->lines as $line) {
            $lines[] = ['sku' => $line->product->sku, 'name' => $line->product->name, 'price' => $line->product->price, 'qty' => $line->qty];
        }
        Tracking::beginCheckout(Money::format($review->totalMinor), $lines);

        return view('pages.checkout');
    }
}
