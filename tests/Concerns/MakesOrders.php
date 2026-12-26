<?php

namespace Tests\Concerns;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Enums\CommissionType;
use App\Enums\MerchantOrderStatus;
use App\Enums\MerchantStatus;
use App\Enums\PaymentMethod;
use App\Enums\ProductStatus;
use App\Mail\StoreMessage;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\Product;
use App\Orders\Coupons;
use App\Orders\PlaceOrder;
use Illuminate\Support\Facades\Mail;

/** Real orders for tests, placed the same way checkout places them (docs/06-orders.md, part 5). */
trait MakesOrders
{
    /**
     * Cairo is open with 50.00 shipping in the demo data (DemoCatalogSeeder).
     *
     * @param  array<string, int>  $lines  SKU => quantity
     * @param  bool  $forget  Leave this browser without access to the order, like another buyer.
     */
    protected function placeOrder(array $lines, string $phone = '01051234567', ?int $customerId = null, bool $forget = false, PaymentMethod $pay = PaymentMethod::Cod, string $email = 'sara@example.test', string $governorate = 'الجيزة', ?string $coupon = null): Order
    {
        $this->app->forgetScopedInstances();
        $cart = app(Cart::class);
        $cart->clear();
        foreach ($lines as $sku => $qty) {
            $cart->set($sku, $qty);
        }

        $where = Governorate::openNamed($governorate);
        $review = $cart->review(app(Catalog::class))->to($where);
        // A coupon as checkout applies it (docs/15-pre-launch.md, part 21.5).
        if ($coupon !== null) {
            $found = Coupon::query()->where('code', $coupon)->first();
            $review = $review->withCoupon($coupon, $found ? Coupons::discount($found, $review->totalMinor) : 0);
        }
        $order = app(PlaceOrder::class)->place($review, [
            'name' => 'سارة أحمد', 'phone' => $phone, 'email' => $email, 'city' => $governorate, 'area' => 'الروضة', 'address' => 'شارع 12، مبنى 4', 'note' => '',
        ], $pay, $customerId, $where);

        $cart->clear();
        if ($forget) {
            session()->forget([PlaceOrder::SEEN, PlaceOrder::LAST]);
        }
        $this->app->forgetScopedInstances();

        return $order;
    }

    /**
     * The store confirmed the order with the buyer (docs/15-pre-launch.md, part 20), set directly:
     * no log, and no "new order" to the merchants. Tests of that step use Transitions::confirmOrder.
     */
    protected function confirm(Order|MerchantOrder $what): void
    {
        $parts = $what instanceof Order ? $what->merchantOrders()->getQuery() : MerchantOrder::query()->whereKey($what->id);
        $parts->where('status', MerchantOrderStatus::New->value)->update(['status' => MerchantOrderStatus::Confirmed->value, 'confirmed_at' => now()]);
    }

    /** The shipments are packed, so they can ship (docs/15-pre-launch.md, part 50). New ones are confirmed first. */
    protected function ready(Order|MerchantOrder $what): void
    {
        $this->confirm($what);
        $parts = $what instanceof Order ? $what->merchantOrders()->getQuery() : MerchantOrder::query()->whereKey($what->id);
        $parts->where('status', MerchantOrderStatus::Confirmed->value)->update(['status' => MerchantOrderStatus::Ready->value, 'ready_at' => now()]);
    }

    /**
     * The merchant from the example in docs/06-orders.md, part 4: tax on, and a pot at 149.00
     * with a 10% commission. Shipping is the governorate's (docs/14-egypt.md, part 5).
     */
    protected function taxedMerchant(string $sku = 'TF-POT', int $qty = 10): Merchant
    {
        $merchant = new Merchant(['trade_name' => 'بيت القدور', 'contact_name' => 'تاجر', 'phone' => '01033333333', 'email' => 'pots@example.test']);
        $merchant->forceFill(['status' => MerchantStatus::Approved, 'approved_at' => now(), 'tax_enabled' => true])->save();

        $product = new Product(['category_id' => Category::query()->first()->id, 'name' => 'قدر كبير', 'description' => 'قدر للتجربة', 'weight' => '2.000']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => ProductStatus::Approved, 'approved_at' => now(), 'commission_type' => CommissionType::Percent, 'commission_value' => '10'])->save();
        $product->variants()->create(['sku' => $sku, 'price' => '149.00', 'qty' => $qty]);

        $merchant->users()->create(['name' => 'تاجر القدور', 'email' => 'pots@example.test', 'phone' => '01033333333', 'password' => 'secret123'])
            ->forceFill(['is_primary' => true])->save();

        return $merchant;
    }

    /**
     * Store emails are kept instead of sent. ->sent lists [email, text] in order; setting it
     * to [] starts the list again from here.
     */
    protected function fakeMail(): object
    {
        Mail::fake();

        return new class
        {
            private int $skip = 0;

            public function __get(string $name): array
            {
                return array_slice(self::all(), $this->skip);
            }

            public function __set(string $name, mixed $value): void
            {
                $this->skip = count(self::all());
            }

            /** @return list<array{0: string, 1: string}> */
            private static function all(): array
            {
                $fake = Mail::getFacadeRoot();
                $mails = [...$fake->queued(StoreMessage::class)->all(), ...$fake->sent(StoreMessage::class)->all()];

                return array_map(fn (StoreMessage $m) => [$m->to[0]['address'], $m->lines[0]], $mails);
            }
        };
    }
}
