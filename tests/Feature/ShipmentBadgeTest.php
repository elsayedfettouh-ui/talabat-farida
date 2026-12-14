<?php

namespace Tests\Feature;

use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** A shipment's own status shows only when the order has more than one (docs/17-redesign.md, part 12, D-306). */
class ShipmentBadgeTest extends TestCase
{
    use MakesOrders;

    private function badges(string $html): int
    {
        return substr_count($html, 'class="st ');
    }

    public function test_one_shipment_shows_the_status_once(): void
    {
        $order = $this->placeOrder(['TF-001' => 1]);

        $html = $this->get('/track/'.$order->number)->assertOk()->getContent();
        $this->assertSame(1, $this->badges($html));
    }

    public function test_two_shipments_show_the_order_status_and_each_shipment(): void
    {
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);

        $html = $this->get('/track/'.$order->number)->assertOk()->assertSee('شحنة 1')->assertSee('شحنة 2')->getContent();
        $this->assertSame(3, $this->badges($html));
    }
}
