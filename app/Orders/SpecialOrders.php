<?php

namespace App\Orders;

use App\Admin\Audit;
use App\Admin\OwnerStore;
use App\Admin\StaleState;
use App\Enums\DepositMethod;
use App\Enums\MerchantOrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SpecialRequestStatus as S;
use App\Models\Governorate;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The money of a special request and the order it becomes (docs/15-pre-launch.md, part 58.9, D-553 to D-556):
 * the deposit as it was paid, what goes back on a cancel, and, once the product is in Egypt, an order with the same
 * number that is shipped and reported like any other, less the deposit on delivery.
 */
final class SpecialOrders
{
    public function __construct(private readonly Transitions $transitions) {}

    /**
     * The buyer paid: the request moves to "deposit paid", and its price is closed.
     *
     * @param  string  $amount  As typed, with the currency's decimals; anything up to the price.
     * @param  string  $day  The Cairo day it was paid, Y-m-d.
     *
     * @throws StaleState
     */
    public function pay(SpecialRequest $request, string $amount, DepositMethod $method, string $day): SpecialRequest
    {
        return DB::transaction(function () use ($request, $amount, $method, $day) {
            $locked = self::lock($request);
            if ($locked->status !== S::Contacted) {
                throw new StaleState;
            }
            // There is no deposit without a price the buyer agreed to.
            if ($locked->price === null) {
                throw new StaleState(__('special.admin.price_first'));
            }
            $paid = Money::toStored($amount);
            if (Amount::milli($paid) < 1 || Amount::milli($paid) > Amount::milli($locked->price)) {
                throw new StaleState(__('special.admin.paid_max'));
            }
            $locked->forceFill([
                'status' => S::Deposit,
                'dates' => [S::Deposit->value => now()->toIso8601ZuluString()] + (array) $locked->dates,
                'deposit_paid' => $paid, 'deposit_method' => $method, 'deposit_paid_on' => $day,
                'refund_terms' => SpecialRefund::termsOf($locked),
            ])->save();
            Audit::record('request.deposit', $locked, [
                __('special.admin.paid') => [null, Money::fromStored($paid)],
                __('special.admin.method') => [null, $method->label()],
                __('special.admin.paid_on') => [null, $day],
            ]);

            return $locked;
        });
    }

    /**
     * Cancels a request whose deposit is paid, with its order when it has one, and writes what goes back to the buyer.
     *
     * @param  S  $seen  The state the page showed.
     * @param  string  $why  One of SpecialRefund::WHY.
     *
     * @throws StaleState
     */
    public function cancel(SpecialRequest $request, S $seen, string $why, string $reason): SpecialRequest
    {
        return DB::transaction(function () use ($request, $seen, $why, $reason) {
            $locked = self::lock($request);
            if ($locked->status !== $seen || ! $locked->held() || ! in_array($why, SpecialRefund::WHY, true)) {
                throw new StaleState;
            }
            $back = SpecialRefund::of($locked, $why);
            if ($part = $locked->order?->merchantOrders->first()) {
                $this->transitions->move($part, $part->status, MerchantOrderStatus::Cancelled, Transitions::ADMIN, Str::limit($reason, 250), settled: true);
            }
            $from = $locked->status;
            $locked->forceFill([
                'status' => S::Cancelled,
                'dates' => [S::Cancelled->value => now()->toIso8601ZuluString()] + (array) $locked->dates,
                'cancel_reason' => $reason,
            ] + $back)->save();
            Audit::record('request.cancel', $locked, [
                __('admin.status') => [$from->label(), S::Cancelled->label()],
                __('special.admin.why') => [null, __('special.admin.whys.'.$why)],
                __('special.admin.refund') => [null, Money::fromStored($back['refund_due'])],
            ], $reason);

            return $locked;
        });
    }

    /** The store sent the money back. @throws StaleState */
    public function refunded(SpecialRequest $request): SpecialRequest
    {
        return DB::transaction(function () use ($request) {
            $locked = self::lock($request);
            if (! $locked->refundWaits()) {
                throw new StaleState;
            }
            $locked->forceFill(['refunded_at' => now()])->save();
            Audit::record('request.refund', $locked, [__('special.admin.refund') => [null, Money::fromStored($locked->refund_due)]]);

            return $locked;
        });
    }

    /**
     * What the order would be: the price with its tax inside, today's shipping to the buyer's governorate, and what is
     * collected on delivery. In minor units; null when the store does not deliver there now.
     *
     * @param  int  $grams  The parcel's weight, for a request that is not from a store product.
     * @return ?array{price: int, tax: int, rate: string, grams: int, fee: int, fee_tax: int, waived: int, total: int, deposit: int, due: int}
     */
    public static function sums(SpecialRequest $request, int $grams = 0): ?array
    {
        $owner = OwnerStore::get();
        $governorate = Governorate::openNamed($request->city);
        $rate = $governorate ? ShippingRates::to($governorate, [$owner->id])[$owner->id] : null;
        if (! $rate?->delivers) {
            return null;
        }
        if ($product = $request->variant?->product) {
            $grams = ShippingRates::grams($product) * $request->qty;
        }
        $tax = $owner->tax_enabled ? (string) Setting::read('tax_rate', '0.00') : '0';
        $price = Money::toMinor(Money::fromStored((string) $request->price));
        // The buyer agreed to a price with everything in it, so its tax is taken out of it, by the piece when it divides.
        $even = $price % $request->qty === 0;
        $priceTax = $even ? Pricing::taxInside(intdiv($price, $request->qty), $tax) * $request->qty : Pricing::taxInside($price, $tax);
        $fee = $rate->forGrams($grams);
        $waived = $request->free_delivery ? $fee : 0;
        $fee -= $waived;
        $feeTax = Pricing::tax($fee, $tax);
        $deposit = Money::toMinor(Money::fromStored((string) ($request->paid() ?? '0.000')));

        return [
            'price' => $price, 'tax' => $priceTax, 'rate' => $tax, 'grams' => $grams, 'fee' => $fee, 'fee_tax' => $feeTax, 'waived' => $waived,
            'total' => $price + $fee + $feeTax, 'deposit' => $deposit, 'due' => $price + $fee + $feeTax - $deposit,
        ];
    }

    /**
     * The product is in Egypt and the buyer gave the address: an order with the request's number, confirmed already,
     * for the store to pack and ship. The stock is not touched: this piece was never in it.
     *
     * @param  array{area: string, address: string, note: string}  $where
     *
     * @throws StaleState
     */
    public function convert(SpecialRequest $request, array $where, int $grams = 0): Order
    {
        return DB::transaction(function () use ($request, $where, $grams) {
            $locked = self::lock($request);
            if ($locked->status !== S::Arrived || $locked->order_id !== null) {
                throw new StaleState;
            }
            $sums = self::sums($locked, $grams) ?? throw new StaleState(__('special.admin.no_delivery', ['city' => $locked->city]));
            $stored = fn (int $minor) => Amount::stored(Amount::fromMinor($minor));
            $base = $sums['price'] - $sums['tax'];

            $order = new Order($where + [
                'number' => $locked->number, 'name' => $locked->name, 'phone' => $locked->phone, 'city' => $locked->city,
                'email' => mb_strtolower((string) $locked->customer?->email) ?: null,
                'payment_method' => PaymentMethod::Cod, 'payment_status' => PaymentStatus::OnDelivery, 'currency' => Currency::code(),
                'subtotal' => $stored($base), 'shipping_total' => $stored($sums['fee']), 'tax_total' => $stored($sums['tax'] + $sums['fee_tax']), 'total' => $stored($sums['total']),
            ]);
            $order->customer_id = $locked->customer_id;
            $order->save();

            $part = new MerchantOrder([
                'subtotal' => $stored($base), 'shipping_fee' => $stored($sums['fee']), 'shipping_tax' => $stored($sums['fee_tax']), 'shipping_waived' => $stored($sums['waived']),
                'shipping_weight' => $sums['grams'] > 0 ? Amount::stored($sums['grams']) : null, 'shipping_fee_to' => (string) Setting::read('shipping_fee_to', MerchantOrder::SHIPPING_TO_MERCHANT),
                'tax_total' => $stored($sums['tax'] + $sums['fee_tax']), 'commission_total' => '0.000', 'total' => $stored($sums['total']),
            ]);
            $part->order()->associate($order);
            $part->merchant()->associate(OwnerStore::get());
            // The buyer agreed when they paid the deposit, so there is nothing left to confirm.
            $part->forceFill(['deposit' => $stored($sums['deposit']), 'status' => MerchantOrderStatus::Confirmed, 'confirmed_at' => now()])->save();

            $variant = $locked->variant;
            $part->items()->save(new OrderItem([
                'product_id' => $variant?->product_id, 'product_variant_id' => $variant?->id,
                'product_name' => $variant?->product?->name ?? $locked->title(190), 'variant_name' => $variant?->label(), 'sku' => $variant?->sku ?? 'SR-'.$locked->number,
                'unit_price' => Amount::stored(intdiv(Amount::fromMinor($base), $locked->qty)), 'qty' => $locked->qty,
                'tax_rate' => $sums['rate'] === '0' ? '0.00' : $sums['rate'], 'tax_amount' => $stored($sums['tax']), 'commission_amount' => '0.000', 'line_total' => $stored($sums['price']),
            ]));

            $locked->forceFill(['order_id' => $order->id])->save();
            Audit::record('request.order', $locked, [
                __('admin.orders.total') => [null, Money::format($sums['total'])],
                __('special.admin.paid') => [null, Money::format($sums['deposit'])],
                __('special.admin.due') => [null, Money::format($sums['due'])],
            ]);

            return $order;
        });
    }

    /** The order was delivered, or a wrong click was taken back: its request says the same. Called by Transitions, in its transaction. */
    public static function follow(MerchantOrder $part): void
    {
        $request = SpecialRequest::query()->where('order_id', $part->order_id)->lockForUpdate()->first();
        $done = in_array($part->status, [MerchantOrderStatus::Delivered, MerchantOrderStatus::Returned], true);
        if (! $request || $done === ($request->status === S::Delivered) || ! in_array($request->status, [S::Arrived, S::Delivered], true)) {
            return;
        }
        $dates = (array) $request->dates;
        unset($dates[S::Delivered->value]);
        if ($done) {
            $dates[S::Delivered->value] = now()->toIso8601ZuluString();
        }
        $request->forceFill(['status' => $done ? S::Delivered : S::Arrived, 'dates' => $dates])->save();
    }

    private static function lock(SpecialRequest $request): SpecialRequest
    {
        return SpecialRequest::query()->whereKey($request->id)->lockForUpdate()->first() ?? throw new StaleState;
    }
}
