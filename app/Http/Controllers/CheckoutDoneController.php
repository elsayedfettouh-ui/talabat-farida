<?php

namespace App\Http\Controllers;

use App\Orders\BuyerOrders;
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

        return view('pages.done', ['order' => $order, 'mine' => $orders->owns($order)]);
    }
}
