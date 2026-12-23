<?php

namespace App\Http\Controllers;

use App\Account\Customer;
use App\Livewire\Login;
use App\Orders\BuyerOrders;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** Account pages; guests are sent to sign in and come back after. */
class AccountController extends Controller
{
    public function login(Customer $customer): View|RedirectResponse
    {
        // A signed-in buyer still gets the form when a merchant or admin page asked for it.
        return $customer->check() && ! Login::forStaff() ? redirect()->route('account') : view('pages.account.login');
    }

    /** Orders by account or by the same Google email, guest ones included (docs/14-egypt.md, part 2). */
    public function index(Customer $customer, BuyerOrders $orders): View|RedirectResponse
    {
        if (! $customer->check()) {
            return redirect()->guest(route('login'));
        }

        return view('pages.account.index', [
            'email' => $customer->email(),
            'orders' => $orders->mine(),
        ]);
    }

    public function order(Customer $customer, BuyerOrders $orders, string $no): View|RedirectResponse|Response
    {
        if (! $customer->check()) {
            return redirect()->guest(route('login'));
        }
        $order = $orders->open((int) $no);
        if (! $order || ! $orders->owns($order)) {
            return response()->view('pages.account.missing', status: 404);
        }

        return view('pages.account.order', ['order' => $order]);
    }

    public function logout(Customer $customer): RedirectResponse
    {
        $customer->logout();

        return redirect()->route('home')->with('toast', __('store.account.logged_out'));
    }
}
