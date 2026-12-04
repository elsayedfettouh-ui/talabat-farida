<?php

namespace App\Http\Controllers;

use App\Account\Customer;
use App\Orders\OrderStore;
use Illuminate\Contracts\View\View;

/**
 * Tracking page: the account owner sees their order directly; a guest sees it
 * after entering the order number and phone (D-014). Otherwise the form.
 */
class TrackController extends Controller
{
    public function __invoke(Customer $customer, OrderStore $orders, ?string $no = null): View
    {
        if ($no !== null) {
            $mine = $customer->check() ? $orders->find($no, $customer->phone()) : null;
            $order = $mine ?? $orders->tracked($no);

            if ($order) {
                return view('pages.track-result', ['order' => $order, 'mine' => $mine !== null]);
            }
        }

        return view('pages.track', ['no' => $no]);
    }
}
