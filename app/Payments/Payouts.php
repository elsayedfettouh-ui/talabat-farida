<?php

namespace App\Payments;

use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentMethod;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\MerchantPayout;
use App\Orders\Transitions;
use App\Support\Amount;
use Illuminate\Support\Collection;

/**
 * What the store owes each merchant (D-149, D-151, docs/07-payments-shipping.md, parts 10 and 11).
 * A delivered shipment counts once its 7-day return window is over:
 *   - paid online: the merchant is owed its net (sub-order total less commission and the store's shipping);
 *   - cash on delivery: the merchant kept the cash, so it owes the commission, and the shipping
 *     when the super admin gives shipping to the store (D-232).
 * Balance = those amounts − money sent to the merchant + money received from it.
 * The store's own shipments are never here.
 */
final class Payouts
{
    /**
     * @return array{lines: list<array{part: MerchantOrder, amount: string}>, waiting: string, earned: string,
     *     movements: Collection<int, MerchantPayout>, sent: string, received: string, balance: string}
     */
    public static function statement(Merchant $merchant): array
    {
        $cut = now()->subDays(Transitions::RETURN_DAYS);
        $parts = MerchantOrder::query()->shownToMerchant()
            ->where('merchant_id', $merchant->id)
            ->where('status', S::Delivered)
            ->with('order:id,number,payment_method')
            ->orderBy('delivered_at')->orderBy('id')
            ->get();

        $lines = [];
        $earned = $waiting = 0;
        foreach ($parts as $part) {
            $amount = self::amount($part);
            if ($part->delivered_at->lessThanOrEqualTo($cut)) {
                $earned += $amount;
                $lines[] = ['part' => $part, 'amount' => Amount::stored($amount)];
            } else {
                $waiting += $amount;
            }
        }

        $movements = MerchantPayout::query()->where('merchant_id', $merchant->id)->with('admin:id,name')
            ->orderByDesc('paid_on')->orderByDesc('id')->get();
        $sent = $movements->where('direction', MerchantPayout::TO_MERCHANT)->sum(fn ($m) => Amount::milli((string) $m->amount));
        $received = $movements->where('direction', MerchantPayout::FROM_MERCHANT)->sum(fn ($m) => Amount::milli((string) $m->amount));

        return [
            'lines' => array_reverse($lines),
            'waiting' => Amount::stored($waiting),
            'earned' => Amount::stored($earned),
            'movements' => $movements,
            'sent' => Amount::stored($sent),
            'received' => Amount::stored($received),
            'balance' => Amount::stored($earned - $sent + $received),
        ];
    }

    /** Every merchant but the store, with its balance, what waits and its last movement. */
    public static function summary(): Collection
    {
        return Merchant::withTrashed()->where('is_owner', false)
            ->where(fn ($q) => $q->whereHas('merchantOrders')->orWhereHas('payouts'))
            ->orderBy('trade_name')->get()
            ->map(function (Merchant $merchant) {
                $statement = self::statement($merchant);

                return [
                    'merchant' => $merchant,
                    'balance' => $statement['balance'],
                    'waiting' => $statement['waiting'],
                    'last' => $statement['movements']->first(),
                ];
            });
    }

    /** In thousandths: + the store owes the merchant, − the merchant owes the store. */
    private static function amount(MerchantOrder $part): int
    {
        return $part->order->payment_method === PaymentMethod::Card
            ? Amount::milli($part->net())
            : -(Amount::milli((string) $part->commission_total) + Amount::milli($part->storeShipping()));
    }
}
