<?php

namespace App\Orders;

use App\Cart\CartReview;
use App\Catalog\Catalog;
use Illuminate\Contracts\Session\Session;

/**
 * Orders kept in the session only, until the orders tables in section 06.
 */
final class OrderStore
{
    private const LIST = 'orders.list';

    private const LAST = 'orders.last';

    public function __construct(private readonly Session $session) {}

    /** Place an order from a checked cart. Copies each name and price as they are now. */
    public function place(CartReview $review, array $customer, string $pay): Order
    {
        $order = new Order(
            no: $this->nextNumber(),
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

        $this->save($order);
        $this->session->put(self::LAST, $order->no);

        return $order;
    }

    public function find(string $no): ?Order
    {
        $data = $this->session->get(self::LIST, [])[$no] ?? null;

        return $data ? Order::fromArray($data) : null;
    }

    /** The order placed last in this session, for the confirmation page. */
    public function last(): ?Order
    {
        $no = $this->session->get(self::LAST);

        return $no ? $this->find((string) $no) : null;
    }

    /**
     * Orders placed with this phone number, newest first.
     *
     * @return list<Order>
     */
    public function forPhone(string $phone): array
    {
        $orders = array_map(fn (array $data) => Order::fromArray($data), array_values($this->session->get(self::LIST, [])));
        $orders = array_values(array_filter($orders, fn (Order $o) => $o->customer['phone'] === $phone));
        usort($orders, fn (Order $a, Order $b) => (int) $b->no <=> (int) $a->no);

        return $orders;
    }

    /**
     * The two demo orders, 1000 and 999, for this phone (docs/05-storefront.md, part 7).
     * Called on local only.
     */
    public function addDemoOrders(Catalog $catalog, string $phone): void
    {
        $demo = [
            ['1000', '2026-11-28', 'shipped', 'card', [['TF-003', 1], ['TF-006', 2]]],
            ['999', '2026-11-12', 'delivered', 'cod', [['TF-001', 1], ['TF-009', 3]]],
        ];

        foreach ($demo as [$no, $date, $status, $pay, $items]) {
            $lines = [];
            foreach ($items as [$sku, $qty]) {
                if ($p = $catalog->find($sku)) {
                    $lines[] = ['sku' => $p->sku, 'name' => $p->name, 'price' => $p->price, 'art' => $p->art, 'qty' => $qty];
                }
            }
            $this->save(new Order($no, $date.'T10:00:00+03:00', $status, $pay, [
                'name' => __('store.account.demo_name'),
                'phone' => $phone,
                'city' => __('store.account.demo_city'),
                'area' => __('store.account.demo_area'),
                'address' => __('store.account.demo_address'),
                'note' => '',
            ], $lines));
        }
    }

    private function save(Order $order): void
    {
        $orders = $this->session->get(self::LIST, []);
        $orders[$order->no] = $order->toArray();
        $this->session->put(self::LIST, $orders);
    }

    /** Preview numbering: one more than the highest number so far, starting at 1001. */
    private function nextNumber(): string
    {
        $numbers = array_map('intval', array_keys($this->session->get(self::LIST, [])));

        return (string) (max([1000, ...$numbers]) + 1);
    }
}
