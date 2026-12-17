<?php

namespace App\Http\Controllers;

use App\Orders\BuyerOrders;
use App\Support\Tracking;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CheckoutDoneController extends Controller
{
    public function __invoke(BuyerOrders $orders): View|RedirectResponse
    {
        $order = $orders->last();
        if (! $order) {
            return redirect()->route('home');
        }

        // "Purchase" once per order and browser (docs/15-pre-launch.md, part 22.4).
        Tracking::purchase($order->loadMissing('merchantOrders.items'));

        return view('pages.done', ['order' => $order, 'mine' => $orders->owns($order)]);
    }
}
