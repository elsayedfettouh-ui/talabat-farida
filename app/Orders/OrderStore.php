<?php

namespace App\Orders;

use App\Cart\CartReview;
use Illuminate\Contracts\Session\Session;

/**
 * Orders kept in the session only, until the orders tables in section 06.
 */
final class OrderStore
{
    private const KEY = 'orders';

    private const LAST = 'orders.last';

    public function __construct(private readonly Session $session) {}

    /** Place an order from a checked cart. Copies each name and price as they are now. */
    public function place(CartReview $review, array $customer, string $pay): Order
    {
        $orders = $this->session->get(self::KEY.'.list', []);

        $order = new Order(
            no: (string) (1001 + count($orders)),
            date: now()->toIso8601String(),
            status: 'new',
            pay: $pay,
            customer: $customer,
            lines: array_map(fn ($line) => [
                'sku' => $line->product->sku,
                'name' => $line->product->name,
                'price' => $line->product->price,
                'art' => $line->product->art,
                'qty' => $line->qty,
            ], $review->lines),
        );

        $orders[$order->no] = $order->toArray();
        $this->session->put(self::KEY.'.list', $orders);
        $this->session->put(self::LAST, $order->no);

        return $order;
    }

    public function find(string $no): ?Order
    {
        $data = $this->session->get(self::KEY.'.list', [])[$no] ?? null;

        return $data ? Order::fromArray($data) : null;
    }

    /** The order placed last in this session, for the confirmation page. */
    public function last(): ?Order
    {
        $no = $this->session->get(self::LAST);

        return $no ? $this->find((string) $no) : null;
    }
}
