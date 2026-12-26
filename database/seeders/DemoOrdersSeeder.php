<?php

namespace Database\Seeders;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentMethod;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Orders\PlaceOrder;
use App\Orders\Transitions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo orders for local only (docs/06-orders.md, part 13), placed the way checkout places
 * them: one from two merchants, one cancelled with a reason, one returned and one delivered.
 * All but the last are confirmed with the buyer first, as the store does before merchants ship
 * (docs/15-pre-launch.md, part 20); 1005 waits for that.
 * All for the demo buyer's email, so they show in that account after Google sign-in with it.
 */
class DemoOrdersSeeder extends Seeder
{
    public const PHONE = '01012345678';

    public const EMAIL = 'buyer@example.test';

    public function run(): void
    {
        $kitchen = Merchant::query()->where('email', 'kitchen@example.test')->first();
        $kettle = $kitchen ? ProductVariant::query()->whereHas('product', fn ($q) => $q->where('merchant_id', $kitchen->id)->where('name', 'like', 'غلاية%'))->value('sku') : null;

        // Oldest first, so the numbers follow the dates.
        // 1001: delivered three days ago, then returned; the stock stays as it is (D-125).
        $returned = $this->place(['TF-003' => 1], 8);
        $this->confirm($returned, 7);
        $part = $returned->merchantOrders->first();
        $this->move($part, S::Ready, 6);
        $this->move($part, S::Shipped, 6);
        $this->move($part, S::Delivered, 3);
        // Only the super admin returns, and the log needs one signed in, so the demo sets it directly.
        $part->forceFill(['status' => S::Returned, 'returned_at' => now()->subDays(2), 'return_reason' => 'وصل المنتج مكسور'])->save();

        // 1002: cancelled by the merchant with the reason the buyer sees.
        $cancelled = $this->place(['TF-006' => 2], 5);
        $this->confirm($cancelled, 5);
        $this->move($cancelled->merchantOrders->first(), S::Cancelled, 4, 'نفدت الكمية عندنا');

        // 1003: delivered yesterday, so it shows in the report.
        $delivered = $this->place(['TF-009' => 3], 4);
        $this->confirm($delivered, 3);
        $this->move($delivered->merchantOrders->first(), S::Ready, 2);
        $this->move($delivered->merchantOrders->first(), S::Shipped, 2);
        $this->move($delivered->merchantOrders->first(), S::Delivered, 1);

        // 1004: from two merchants, confirmed; the store's part is shipped, the merchant's part waits to ship.
        $two = $this->place(array_filter(['TF-001' => 1, $kettle => 1]), 3);
        $this->confirm($two, 3);
        $this->move($two->merchantOrders->first(), S::Ready, 2);
        $this->move($two->merchantOrders->first(), S::Shipped, 2);

        // 1005: new, placed today, waiting for the store to confirm it with the buyer.
        $this->place(['TF-002' => 1], 0);
    }

    /** @param  array<string, int>  $lines  SKU => quantity */
    private function place(array $lines, int $daysAgo): Order
    {
        app()->forgetScopedInstances();
        $cart = app(Cart::class);
        $cart->clear();
        foreach ($lines as $sku => $qty) {
            $cart->set($sku, $qty);
        }
        $cairo = Governorate::openNamed('القاهرة');
        $order = app(PlaceOrder::class)->place($cart->review(app(Catalog::class))->to($cairo), [
            'name' => 'عميل تجريبي', 'phone' => self::PHONE, 'email' => self::EMAIL, 'city' => $cairo->name, 'area' => 'مدينة نصر', 'address' => 'شارع عباس العقاد، عمارة 10، شقة 3', 'note' => '',
        ], PaymentMethod::Cod, null, $cairo);
        $cart->clear();
        if ($daysAgo === 0) {
            return $order->load('merchantOrders');
        }

        $at = now()->subDays($daysAgo);
        $order->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        $order->merchantOrders()->update(['created_at' => $at, 'updated_at' => $at]);

        return $order->load('merchantOrders');
    }

    private function move(MerchantOrder $part, S $to, int $daysAgo, ?string $reason = null): void
    {
        $this->travel($daysAgo, fn () => app(Transitions::class)->move($part->fresh(), $part->fresh()->status, $to, Transitions::MERCHANT, $reason));
    }

    /** Confirmed with the buyer some days ago. Transitions::confirmOrder logs it under a signed-in super admin, so the demo sets it directly. */
    private function confirm(Order $order, int $daysAgo): void
    {
        $order->merchantOrders()->update(['status' => S::Confirmed->value, 'confirmed_at' => now()->subDays($daysAgo)]);
        $order->load('merchantOrders');
    }

    /** Run a step as if it happened some days ago, so the dates on the timeline differ. */
    private function travel(int $daysAgo, callable $step): void
    {
        $now = now();
        Carbon::setTestNow($now->copy()->subDays($daysAgo));
        try {
            $step();
        } finally {
            Carbon::setTestNow();
        }
    }
}
