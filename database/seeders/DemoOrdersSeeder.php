<?php

namespace Database\Seeders;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Orders\PlaceOrder;
use App\Orders\Transitions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo orders for local only (docs/06-orders.md, part 13), placed the way checkout places
 * them: one from two merchants, one cancelled with a reason, one returned and one delivered.
 * All for the demo buyer 0512345678, so they show in that account after sign-in.
 */
class DemoOrdersSeeder extends Seeder
{
    public const PHONE = '0512345678';

    public function run(): void
    {
        $kitchen = Merchant::query()->where('email', 'kitchen@example.test')->first();
        $kettle = $kitchen ? ProductVariant::query()->whereHas('product', fn ($q) => $q->where('merchant_id', $kitchen->id)->where('name', 'like', 'غلاية%'))->value('sku') : null;

        // Oldest first, so the numbers follow the dates.
        // 1001: delivered three days ago, then returned; the stock stays as it is (D-125).
        $returned = $this->place(['TF-003' => 1], 8);
        $part = $returned->merchantOrders->first();
        $this->move($part, S::Shipped, 6);
        $this->move($part, S::Delivered, 3);
        // Only the super admin returns, and the log needs one signed in, so the demo sets it directly.
        $part->forceFill(['status' => S::Returned, 'returned_at' => now()->subDays(2), 'return_reason' => 'وصل المنتج مكسور'])->save();

        // 1002: cancelled by the merchant with the reason the buyer sees.
        $cancelled = $this->place(['TF-006' => 2], 5);
        $this->move($cancelled->merchantOrders->first(), S::Cancelled, 4, 'نفدت الكمية عندنا');

        // 1003: delivered yesterday, so it shows in the report.
        $delivered = $this->place(['TF-009' => 3], 4);
        $this->move($delivered->merchantOrders->first(), S::Shipped, 2);
        $this->move($delivered->merchantOrders->first(), S::Delivered, 1);

        // 1004: from two merchants; the store's part is shipped, the merchant's part is new.
        $two = $this->place(array_filter(['TF-001' => 1, $kettle => 1]), 3);
        $this->move($two->merchantOrders->first(), S::Shipped, 2);

        // Card orders (docs/07-payments-shipping.md): 1005 paid and shipped with a tracking number,
        // 1006 still waiting for its payment. Made-up demo payment, no gateway is called.
        $paid = $this->place(['TF-004' => 1], 1, PaymentMethod::Card);
        $paid->forceFill(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()->subDay(), 'payment_expires_at' => null])->save();
        $payment = new Payment(['gateway' => 'moyasar', 'gateway_id' => 'demo_payment_1005', 'method' => 'creditcard', 'card_brand' => 'mada', 'card_last4' => '1010', 'amount' => $paid->total, 'currency' => 'SAR', 'status' => 'paid', 'message' => 'APPROVED']);
        $payment->order()->associate($paid)->save();
        $this->travel(0, fn () => app(Transitions::class)->move($paid->merchantOrders->first(), S::New, S::Shipped, Transitions::MERCHANT, null, ['carrier' => 'سمسا', 'tracking_number' => '2384756']));

        $this->place(['TF-002' => 1], 0, PaymentMethod::Card);
    }

    /** @param  array<string, int>  $lines  SKU => quantity */
    private function place(array $lines, int $daysAgo, PaymentMethod $pay = PaymentMethod::Cod): Order
    {
        app()->forgetScopedInstances();
        $cart = app(Cart::class);
        $cart->clear();
        foreach ($lines as $sku => $qty) {
            $cart->set($sku, $qty);
        }
        // Card needs Moyasar keys to be offered; demo orders are placed without asking the gateway.
        $keys = config('services.moyasar');
        if ($pay === PaymentMethod::Card) {
            config(['services.moyasar.publishable_key' => 'pk_test_demo', 'services.moyasar.secret_key' => 'sk_test_demo']);
        }
        try {
            $order = app(PlaceOrder::class)->place($cart->review(app(Catalog::class)), [
                'name' => 'عميل تجريبي', 'phone' => self::PHONE, 'city' => 'الرياض', 'area' => 'النرجس', 'address' => 'شارع 10، فيلا 3', 'note' => '',
            ], $pay, null);
        } finally {
            config(['services.moyasar' => $keys]);
        }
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
