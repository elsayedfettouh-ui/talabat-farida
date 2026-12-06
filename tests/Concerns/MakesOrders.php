<?php

namespace Tests\Concerns;

use App\Auth\SmsSender;
use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Enums\CommissionType;
use App\Enums\MerchantStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Orders\PlaceOrder;

/** Real orders for tests, placed the same way checkout places them (docs/06-orders.md, part 5). */
trait MakesOrders
{
    /**
     * @param  array<string, int>  $lines  SKU => quantity
     * @param  bool  $forget  Leave this browser without access to the order, like another buyer.
     */
    protected function placeOrder(array $lines, string $phone = '0551234567', ?int $customerId = null, bool $forget = false, PaymentMethod $pay = PaymentMethod::Cod): Order
    {
        $this->app->forgetScopedInstances();
        $cart = app(Cart::class);
        $cart->clear();
        foreach ($lines as $sku => $qty) {
            $cart->set($sku, $qty);
        }

        $order = app(PlaceOrder::class)->place($cart->review(app(Catalog::class)), [
            'name' => 'سارة أحمد', 'phone' => $phone, 'city' => 'جدة', 'area' => 'الروضة', 'address' => 'شارع 12، مبنى 4', 'note' => '',
        ], $pay, $customerId);

        $cart->clear();
        if ($forget) {
            session()->forget([PlaceOrder::SEEN, PlaceOrder::LAST]);
        }
        $this->app->forgetScopedInstances();

        return $order;
    }

    /**
     * The merchant from the example in docs/06-orders.md, part 4: tax 15% on, shipping 25.00,
     * and a pot at 149.00 with a 10% commission.
     */
    protected function taxedMerchant(string $sku = 'TF-POT', int $qty = 10): Merchant
    {
        $merchant = new Merchant(['trade_name' => 'بيت القدور', 'contact_name' => 'تاجر', 'phone' => '0533333333', 'email' => 'pots@example.test']);
        $merchant->forceFill(['status' => MerchantStatus::Approved, 'approved_at' => now(), 'tax_enabled' => true, 'shipping_fee' => '25.00'])->save();

        $product = new Product(['category_id' => Category::query()->first()->id, 'name' => 'قدر كبير', 'description' => 'قدر للتجربة']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => ProductStatus::Approved, 'approved_at' => now(), 'commission_type' => CommissionType::Percent, 'commission_value' => '10'])->save();
        $product->variants()->create(['sku' => $sku, 'price' => '149.00', 'qty' => $qty]);

        $merchant->users()->create(['name' => 'تاجر القدور', 'email' => 'pots@example.test', 'phone' => '0533333333', 'password' => 'secret123'])
            ->forceFill(['is_primary' => true])->save();

        return $merchant;
    }

    /** Text messages are kept here instead of the log. */
    protected function fakeSms(): object
    {
        $sms = new class implements SmsSender
        {
            /** @var list<array{0: string, 1: string}> */
            public array $sent = [];

            public function send(string $phone, string $message): void
            {
                $this->sent[] = [$phone, $message];
            }
        };
        $this->app->instance(SmsSender::class, $sms);

        return $sms;
    }
}
