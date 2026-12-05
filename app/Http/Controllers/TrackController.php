<?php

namespace App\Http\Controllers;

use App\Orders\BuyerOrders;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Tracking page: the account owner sees their order directly; a guest sees it
 * after entering the order number and phone (D-014). Otherwise the form.
 * Each shipment shows its own steps (D-126).
 */
class TrackController extends Controller
{
    public function __invoke(BuyerOrders $orders, ?string $no = null): View
    {
        if ($no !== null && ($order = $orders->open((int) $no))) {
            return view('pages.track-result', ['order' => $order, 'mine' => $orders->owns($order)]);
        }

        return view('pages.track', ['no' => $no]);
    }

    /** The order laid out for printing, without the merchant or the words "tax invoice" (D-129). */
    public function print(BuyerOrders $orders, string $no): View|Response
    {
        $order = $orders->open((int) $no) ?? abort(404);

        return view('pages.order-print', ['order' => $order]);
    }
}
