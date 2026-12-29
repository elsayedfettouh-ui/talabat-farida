<?php

namespace App\Orders;

use App\Cart\CartReview;
use App\Content\Content;
use App\Enums\MerchantStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Stock\Stock;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

/**
 * Turns a checked cart into an order (docs/06-orders.md, part 5). In one transaction:
 * lock the variants, check each line again, take the next number, write the order with
 * one part per merchant and copied lines (D-064), and take the stock (D-123).
 * Each part pays the governorate's shipping once (docs/14-egypt.md, part 5, D-226).
 */
final class PlaceOrder
{
    /** Orders this browser placed or unlocked by number and phone (D-014). */
    public const SEEN = 'orders.seen';

    public const LAST = 'orders.last';

    public function __construct(private readonly Session $session, private readonly Notify $notify) {}

    /**
     * @param  array{name: string, phone: string, email: string, city: string, area: string, address: string, note: string}  $details
     *                                                                                                                                 city holds the governorate's name.
     *
     * @throws CartChanged when a price, the stock or a product changed since the cart was checked.
     * @throws CouponRefused when the review's coupon cannot be used any more, or its discount changed (docs/15-pre-launch.md, part 21.5).
     */
    public function place(CartReview $review, array $details, PaymentMethod $pay, ?int $customerId, Governorate $governorate): Order
    {
        if (! $pay->enabled() || $review->isEmpty() || $review->blocked) {
            throw new CartChanged;
        }

        // SKU => [quantity, price shown with tax, in minor units]
        $wanted = [];
        foreach ($review->lines as $line) {
            $wanted[$line->product->sku] = [$line->qty, $line->product->priceMinor()];
        }

        $order = DB::transaction(function () use ($wanted, $details, $pay, $customerId, $governorate, $review) {
            // The price as it is now, read again inside the transaction.
            $governorate = Governorate::query()->open()->whereKey($governorate->id)->first() ?? throw new CartChanged;
            $shippingTo = Setting::read('shipping_fee_to', MerchantOrder::SHIPPING_TO_MERCHANT) === MerchantOrder::SHIPPING_TO_STORE
                ? MerchantOrder::SHIPPING_TO_STORE : MerchantOrder::SHIPPING_TO_MERCHANT;
            $variants = ProductVariant::query()
                ->whereIn('sku', array_keys($wanted))
                ->with(['product.merchant', 'product.category', 'optionValue1', 'optionValue2'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('sku');

            $rate = (string) Setting::read('tax_rate', '0.00');
            $groups = [];
            foreach ($wanted as $sku => [$qty, $shown]) {
                $variant = $variants->get($sku);
                $product = $variant?->product;
                $merchant = $product?->merchant;
                if (! $variant || ! $product || $product->status !== ProductStatus::Approved || ! $product->category
                    || ! $merchant || $merchant->status !== MerchantStatus::Approved || $variant->qty < $qty) {
                    throw new CartChanged;
                }
                $taxRate = $merchant->tax_enabled ? $rate : '0';
                $unit = Money::toMinor(Money::fromStored($variant->price));
                $tax = Pricing::tax($unit, $taxRate);
                if ($unit + $tax !== $shown) {
                    throw new CartChanged;
                }
                $groups[$merchant->id]['merchant'] = $merchant;
                $groups[$merchant->id]['rate'] = $taxRate;
                $groups[$merchant->id]['lines'][] = compact('variant', 'product', 'qty', 'unit', 'tax');
            }

            // The coupon, checked again under a lock on its row, so its limit holds for two orders at once (part 21.2).
            $products = array_map(fn (array $g) => array_sum(array_map(fn (array $l) => ($l['unit'] + $l['tax']) * $l['qty'], $g['lines'])), array_values($groups));
            $coupon = null;
            $discounts = array_fill(0, count($products), 0);
            if ($review->coupon() !== null) {
                $coupon = app(Coupons::class)->check($review->coupon(), array_sum($products), $details['phone'], lock: true);
                $discount = Coupons::discount($coupon, array_sum($products));
                if ($discount !== $review->discountMinor()) {
                    throw new CouponRefused(__('store.coupon.changed'));
                }
                $discounts = Coupons::split($discount, $products);
            }

            // Shipping by weight at each merchant's price now, and only where it delivers. The buyer pays
            // what checkout showed, so another price sends them back (docs/14-egypt.md, part 5.1, D-510, D-511).
            $rates = ShippingRates::to($governorate, array_keys($groups));
            $shipping = 0;
            foreach ($groups as $id => $group) {
                if (! $rates[$id]->delivers) {
                    throw new CartChanged;
                }
                $grams = array_sum(array_map(fn (array $l) => ShippingRates::grams($l['product']) * $l['qty'], $group['lines']));
                $groups[$id]['grams'] = $grams;
                $groups[$id]['fee'] = $rates[$id]->forGrams($grams);
                $shipping += $groups[$id]['fee'] + Pricing::tax($groups[$id]['fee'], $group['rate']);
            }

            // Free shipping on the products less the coupon, as the buyer saw it (docs/15-pre-launch.md, part 23.2, 23.4).
            $free = FreeShipping::applies(array_sum($products) - array_sum($discounts));
            if ($free !== $review->freeShipping() || (! $free && $shipping !== $review->shippingMinor())) {
                throw new CartChanged;
            }

            $order = new Order(['city' => $governorate->name, 'email' => mb_strtolower($details['email']) ?: null] + $details + [
                'number' => self::nextNumber(),
                'payment_method' => $pay,
                'payment_status' => PaymentStatus::OnDelivery,
                'currency' => Currency::code(),
                'subtotal' => '0', 'shipping_total' => '0', 'tax_total' => '0', 'total' => '0',
            ]);
            $order->customer_id = $customerId;
            if ($coupon) {
                $order->forceFill(['coupon_id' => $coupon->id, 'coupon_code' => $coupon->code, 'discount_total' => $this->stored(array_sum($discounts))]);
            }
            // The buyer terms version agreed to with this order (docs/15-pre-launch.md, part 13.4, D-336).
            $order->terms_version = Content::version('terms');
            $order->save();

            $sums = ['subtotal' => 0, 'shipping_total' => 0, 'tax_total' => 0];
            foreach (array_values($groups) as $i => $group) {
                $part = $this->part($order, $group['merchant'], $group['rate'], $group['lines'], $this->stored($group['fee']), $group['grams'], $shippingTo, $discounts[$i], $free);
                $sums['subtotal'] += Amount::milli($part->subtotal);
                $sums['shipping_total'] += Amount::milli($part->shipping_fee);
                $sums['tax_total'] += Amount::milli($part->tax_total);
            }
            $order->forceFill([
                'subtotal' => Amount::stored($sums['subtotal']),
                'shipping_total' => Amount::stored($sums['shipping_total']),
                'tax_total' => Amount::stored($sums['tax_total']),
                // What the buyer pays: the shipments less the coupon. Each shipment keeps its own total (part 21.3).
                'total' => Amount::stored(array_sum($sums) - Amount::fromMinor(array_sum($discounts))),
            ])->save();

            return $order;
        });

        $order->load('merchantOrders.merchant');
        $this->notify->placed($order);
        $this->session->put(self::LAST, $order->id);
        self::remember($this->session, $order);

        return $order;
    }

    /** Lets this browser open the order later without signing in (guest tracking). */
    public static function remember(Session $session, Order $order): void
    {
        $seen = $session->get(self::SEEN, []);
        $seen[] = $order->id;
        $session->put(self::SEEN, array_values(array_unique($seen)));
    }

    /** @param  list<array{variant: ProductVariant, product: Product, qty: int, unit: int, tax: int}>  $lines */
    private function part(Order $order, Merchant $merchant, string $rate, array $lines, string $fee, int $grams, string $shippingTo, int $discount = 0, bool $free = false): MerchantOrder
    {
        // A free shipment keeps the price it would have cost, for the merchant's statement and the report (part 23.3).
        $waived = $free ? $fee : '0.000';
        $fee = $free ? '0.000' : $fee;
        $shipping = Money::toMinor(Money::fromStored($fee));
        $shippingTax = Pricing::tax($shipping, $rate);

        $part = new MerchantOrder;
        $part->order()->associate($order);
        $part->merchant()->associate($merchant);
        $part->fill(['subtotal' => '0', 'shipping_fee' => $fee, 'shipping_tax' => $this->stored($shippingTax), 'shipping_waived' => $waived, 'shipping_weight' => $grams > 0 ? Amount::stored($grams) : null, 'shipping_fee_to' => $shippingTo, 'tax_total' => '0', 'total' => '0']);
        $part->save();

        $subtotal = $tax = $commission = 0;
        foreach ($lines as ['variant' => $variant, 'product' => $product, 'qty' => $qty, 'unit' => $unit, 'tax' => $unitTax]) {
            // The owner's products carry no commission (D-074).
            $type = $merchant->is_owner ? null : $product->commission_type;
            $value = $merchant->is_owner ? null : $product->commission_value;
            $lineCommission = Pricing::commission($unit, $qty, $type, $value);

            $item = new OrderItem([
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'product_name' => $product->name,
                'variant_name' => $variant->label(),
                'sku' => $variant->sku,
                'unit_price' => $variant->price,
                'qty' => $qty,
                'tax_rate' => $rate === '0' ? '0.00' : $rate,
                'tax_amount' => $this->stored($unitTax * $qty),
                'commission_type' => $type,
                'commission_value' => $value,
                'commission_amount' => $this->stored($lineCommission),
                'line_total' => $this->stored(($unit + $unitTax) * $qty),
            ]);
            $part->items()->save($item);

            Stock::moveLocked($variant, StockMovement::SALE, -$qty, merchantOrderId: $part->id);
            $subtotal += $unit * $qty;
            $tax += $unitTax * $qty;
            $commission += $lineCommission;
        }

        $part->forceFill([
            'subtotal' => $this->stored($subtotal),
            'tax_total' => $this->stored($tax + $shippingTax),
            'commission_total' => $this->stored($commission),
            'total' => $this->stored($subtotal + $shipping + $tax + $shippingTax),
            // The coupon's share, paid by the store: the merchant collects total − discount (part 21.3).
            'discount' => $this->stored($discount),
        ])->save();

        return $part;
    }

    /** The next order number, under a lock on its settings row (D-127). Special requests count with the orders (D-546). */
    public static function nextNumber(): int
    {
        $row = Setting::query()->whereKey('order_number')->lockForUpdate()->first();
        if (! $row) {
            $row = Setting::query()->create(['key' => 'order_number', 'value' => (string) max(1000, (int) Order::query()->max('number'))]);
        }
        $next = (int) $row->value + 1;
        $row->forceFill(['value' => (string) $next])->save();

        return $next;
    }

    private function stored(int $minor): string
    {
        return Amount::stored(Amount::fromMinor($minor));
    }
}
