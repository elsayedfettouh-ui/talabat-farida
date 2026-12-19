<?php

namespace App\Payments;

use App\Enums\MerchantOrderStatus as S;
use App\Enums\PaymentMethod;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\MerchantPayout;
use App\Orders\Transitions;
use App\Support\Amount;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Each merchant's statement as a ledger (D-279, D-280, docs/16-reports.md, part 4). Worked out from the
 * shipments and the money moved, with no table of its own:
 *   - a delivered shipment counts on its delivery day. Cash on delivery: the merchant kept the cash, so it
 *     owes the commission, and the shipping when the super admin gives shipping to the store (D-232), as a
 *     debit. Paid online (old orders only): the store owes its net, as a credit;
 *   - a return reverses that line on its return day;
 *   - money sent to the merchant is a debit, money received from it a credit;
 *   - an adjustment, written by hand with its reason, is a debit or a credit with no money moved (D-496).
 * Balance = credits − debits: above zero the store owes the merchant, below zero the merchant owes the store.
 * The store's own shipments are never here.
 */
final class Payouts
{
    public const DELIVERY = 'delivery';

    public const RETURN = 'return';

    /** The coupon's share on a cash shipment, which the store pays (docs/15-pre-launch.md, part 21.4), and its reversal on a return. */
    public const COUPON = 'coupon';

    public const COUPON_RETURN = 'coupon_return';

    /** Free shipping the store pays a merchant who keeps the shipping fee (part 23.3), and its reversal on a return. */
    public const FREE_SHIPPING = 'free_shipping';

    public const FREE_SHIPPING_RETURN = 'free_shipping_return';

    /**
     * The whole statement, or between two Cairo days with the balance before and after them.
     *
     * @return array{opening: string, rows: list<array{date: string, kind: string, part: ?MerchantOrder, payout: ?MerchantPayout,
     *     commission: ?string, shipping: ?string, debit: ?string, credit: ?string, balance: string}>,
     *     debit: string, credit: string, closing: string, balance: string, waiting: string, movements: Collection<int, MerchantPayout>}
     */
    public static function statement(Merchant $merchant, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $entries = self::entries($merchant);
        $start = $from?->toDateString();
        $end = $to?->toDateString();

        $opening = $balance = $debits = $credits = $all = 0;
        $rows = [];
        foreach ($entries as $e) {
            $all += $e['amount'];
            if ($start !== null && $e['date'] < $start) {
                $opening += $e['amount'];

                continue;
            }
            if ($end !== null && $e['date'] > $end) {
                continue;
            }
            $e['amount'] < 0 ? $debits -= $e['amount'] : $credits += $e['amount'];
            $rows[] = $e;
        }

        $balance = $opening;
        $lines = [];
        foreach ($rows as $e) {
            $balance += $e['amount'];
            $lines[] = [
                'date' => $e['date'],
                'kind' => $e['kind'],
                'part' => $e['part'],
                'payout' => $e['payout'],
                'commission' => $e['commission'],
                'shipping' => $e['shipping'],
                'debit' => $e['amount'] < 0 ? Amount::stored(-$e['amount']) : null,
                'credit' => $e['amount'] > 0 ? Amount::stored($e['amount']) : null,
                'balance' => Amount::stored($balance),
            ];
        }

        return [
            'opening' => Amount::stored($opening),
            'rows' => $lines,
            'debit' => Amount::stored($debits),
            'credit' => Amount::stored($credits),
            'closing' => Amount::stored($balance),
            'balance' => Amount::stored($all),
            'waiting' => Amount::stored(self::waiting($entries)),
            'movements' => MerchantPayout::query()->where('merchant_id', $merchant->id)->with('admin:id,name')
                ->orderByDesc('paid_on')->orderByDesc('id')->get(),
        ];
    }

    /** Every merchant but the store, with its balance, what of it is still in the return window, and its last movement. */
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

    /**
     * All the merchant's lines, oldest first: by Cairo day, the shipments of a day before its money moved.
     *
     * @return list<array{date: string, kind: string, at: int, part: ?MerchantOrder, payout: ?MerchantPayout, commission: ?string, shipping: ?string, amount: int, window: bool}>
     */
    private static function entries(Merchant $merchant): array
    {
        $parts = MerchantOrder::query()->shownToMerchant()
            ->where('merchant_id', $merchant->id)
            ->whereIn('status', [S::Delivered, S::Returned])
            ->whereNotNull('delivered_at')
            ->with('order:id,number,payment_method')
            ->get();
        $cut = now()->subDays(Transitions::RETURN_DAYS);

        $entries = [];
        foreach ($parts as $part) {
            $amount = self::amount($part);
            $card = $part->order->payment_method === PaymentMethod::Card;
            $line = [
                'part' => $part, 'payout' => null,
                'commission' => $card ? null : Amount::stored(Amount::milli((string) $part->commission_total)),
                'shipping' => $card || Amount::milli($part->storeShipping()) === 0 ? null : $part->storeShipping(),
            ];
            $entries[] = $line + [
                'date' => $part->delivered_at->display()->toDateString(), 'kind' => self::DELIVERY, 'at' => $part->delivered_at->getTimestamp(),
                'amount' => $amount, 'window' => $part->status === S::Delivered && $part->delivered_at->greaterThan($cut),
            ];
            if ($part->status === S::Returned && $part->returned_at) {
                $entries[] = $line + [
                    'date' => $part->returned_at->display()->toDateString(), 'kind' => self::RETURN, 'at' => $part->returned_at->getTimestamp(),
                    'amount' => -$amount, 'window' => false,
                ];
            }
            // Cash: the merchant collected the total less the coupon, so the store owes it the coupon's share (part 21.4).
            // And when the buyer shipped free, the shipping the merchant keeps (docs/15-pre-launch.md, part 23.3, D-419).
            $owed = [
                [self::COUPON, self::COUPON_RETURN, $part->hasDiscount(), (string) $part->discount],
                [self::FREE_SHIPPING, self::FREE_SHIPPING_RETURN, $part->freeShippingOwed(), (string) $part->shipping_waived],
            ];
            foreach ($owed as [$kind, $back, $due, $stored]) {
                if ($card || ! $due) {
                    continue;
                }
                $milli = Amount::milli($stored);
                $credit = ['part' => $part, 'payout' => null, 'commission' => null, 'shipping' => null];
                $entries[] = $credit + [
                    'date' => $part->delivered_at->display()->toDateString(), 'kind' => $kind, 'at' => $part->delivered_at->getTimestamp(),
                    'amount' => $milli, 'window' => $part->status === S::Delivered && $part->delivered_at->greaterThan($cut),
                ];
                if ($part->status === S::Returned && $part->returned_at) {
                    $entries[] = $credit + [
                        'date' => $part->returned_at->display()->toDateString(), 'kind' => $back, 'at' => $part->returned_at->getTimestamp(),
                        'amount' => -$milli, 'window' => false,
                    ];
                }
            }
        }

        foreach (MerchantPayout::query()->where('merchant_id', $merchant->id)->get() as $payout) {
            $milli = Amount::milli((string) $payout->amount);
            $entries[] = [
                'date' => $payout->paid_on->toDateString(), 'kind' => $payout->direction, 'at' => PHP_INT_MAX - 1_000_000_000 + $payout->id,
                'part' => null, 'payout' => $payout, 'commission' => null, 'shipping' => null,
                'amount' => $payout->isDebit() ? -$milli : $milli, 'window' => false,
            ];
        }

        usort($entries, fn ($a, $b) => [$a['date'], $a['at']] <=> [$b['date'], $b['at']]);

        return $entries;
    }

    /** The "details" cell of a ledger line, like "توصيل طلب 1012، عمولة 45.00، وشحن 50.00". */
    public static function details(array $row, bool $forMerchant): string
    {
        $number = $row['part']?->order->number;
        if ($row['kind'] === self::RETURN) {
            return __('payments.payouts.ledger.return', ['number' => $number]);
        }
        if (in_array($row['kind'], [self::COUPON, self::COUPON_RETURN, self::FREE_SHIPPING, self::FREE_SHIPPING_RETURN], true)) {
            return __('payments.payouts.ledger.'.$row['kind'], ['number' => $number]);
        }
        if ($row['kind'] === self::DELIVERY) {
            if ($row['commission'] === null) {
                return __('payments.payouts.ledger.delivery_card', ['number' => $number]);
            }
            $text = __('payments.payouts.ledger.delivery', ['number' => $number]).'، '.__('payments.payouts.ledger.commission', ['amount' => Money::fromStored($row['commission'])]);

            return $row['shipping'] === null ? $text : $text.'، '.__('payments.payouts.ledger.shipping', ['amount' => Money::fromStored($row['shipping'])]);
        }
        $payout = $row['payout'];
        $text = __('payments.payouts.ledger.'.$payout->direction.($forMerchant ? '_you' : ''));
        if ($payout->reference) {
            $text .= ' ('.__('payments.payouts.ledger.reference', ['ref' => $payout->reference]).')';
        }

        return $payout->note ? $text.': '.$payout->note : $text;
    }

    /** The delivery lines still in the return window, in thousandths (D-288). */
    private static function waiting(array $entries): int
    {
        return array_sum(array_map(fn ($e) => $e['window'] ? $e['amount'] : 0, $entries));
    }

    /** In thousandths: + the store owes the merchant, − the merchant owes the store. */
    private static function amount(MerchantOrder $part): int
    {
        return $part->order->payment_method === PaymentMethod::Card
            ? Amount::milli($part->net())
            : -(Amount::milli((string) $part->commission_total) + Amount::milli($part->storeShipping()));
    }
}
