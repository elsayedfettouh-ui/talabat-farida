<?php

namespace App\Orders;

use App\Account\Customer;
use App\Models\Order;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;

/**
 * The orders a buyer may open (D-014, D-135): their own when signed in (by account or
 * the same Google email, docs/14-egypt.md, part 2), or orders this browser placed or
 * unlocked with number and phone.
 */
final class BuyerOrders
{
    public function __construct(private readonly Session $session, private readonly Customer $customer) {}

    /** @return Collection<int, Order> Newest first. */
    public function mine(): Collection
    {
        $user = $this->customer->user();
        if (! $user) {
            return new Collection;
        }

        return Order::query()->ofCustomer($user)->with('merchantOrders')->orderByDesc('number')->get();
    }

    /** The order by number, if this buyer may open it. */
    public function open(int $number): ?Order
    {
        $order = Order::query()->where('number', $number)->first();
        if (! $order) {
            return null;
        }

        return $this->owns($order) || $this->unlocked($order) ? $this->load($order) : null;
    }

    public function owns(Order $order): bool
    {
        $user = $this->customer->user();

        return $user !== null && ($order->customer_id === $user->id
            || ($user->email && $order->email && mb_strtolower($order->email) === mb_strtolower($user->email)));
    }

    /** Number and phone together, as at checkout; one answer for both being wrong (D-014). */
    public function find(int $number, string $phone): ?Order
    {
        $order = Order::query()->where('number', $number)->where('phone', $phone)->first();
        if ($order) {
            PlaceOrder::remember($this->session, $order);
        }

        return $order;
    }

    /** The order this browser placed last, for the confirmation page. */
    public function last(): ?Order
    {
        $id = $this->session->get(PlaceOrder::LAST);
        $order = $id ? Order::query()->find($id) : null;

        return $order ? $this->load($order) : null;
    }

    private function unlocked(Order $order): bool
    {
        return in_array($order->id, $this->session->get(PlaceOrder::SEEN, []), true);
    }

    private function load(Order $order): Order
    {
        return $order->load(['merchantOrders.items.product.images']);
    }
}
