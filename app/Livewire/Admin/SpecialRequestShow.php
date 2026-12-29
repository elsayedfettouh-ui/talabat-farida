<?php

namespace App\Livewire\Admin;

use App\Admin\StaleState;
use App\Enums\DepositMethod;
use App\Enums\SpecialRequestStatus as S;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\AsksReason;
use App\Models\SpecialRequest;
use App\Orders\SpecialOrders;
use App\Orders\SpecialRefund;
use App\Orders\SpecialRequests;
use App\Support\Amount;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * One special request: the WhatsApp message, the price with its deposit, the state, the deposit as it was paid, what goes
 * back on a cancel, and the order it becomes (docs/15-pre-launch.md, part 58, D-547, D-548, D-553 to D-556).
 */
class SpecialRequestShow extends Component
{
    use AdminScreen;
    use AsksReason;

    public const NEEDS = 'orders';

    public SpecialRequest $request;

    public string $price = '';

    /** The deposit as it was paid. */
    public string $paid = '';

    public string $method = '';

    public string $paid_on = '';

    /** Why a request with a deposit is cancelled: one of SpecialRefund::WHY. */
    public string $why = '';

    /** Where the order goes, and the parcel's kilograms when it is not a store product. */
    public string $area = '';

    public string $address = '';

    public string $note = '';

    public string $weight = '';

    public function mount(): void
    {
        $this->price = $this->request->price === null ? '' : Money::fromStored($this->request->price);
    }

    public function savePrice(SpecialRequests $requests): void
    {
        $this->price = self::number($this->price);
        $this->validate(
            ['price' => ['required', 'regex:'.self::amount(), 'numeric', 'gt:0']],
            [], ['price' => __('special.admin.price')],
        );
        $this->attempt(function () use ($requests) {
            $this->request = $requests->quote($this->request, $this->price);
            $this->price = Money::fromStored($this->request->price);
            $this->dispatch('toast', message: __('special.admin.price_saved'));
        });
    }

    /** @param  string  $seen  The state the page showed. */
    public function move(string $seen, string $to, SpecialRequests $requests): void
    {
        $from = S::tryFrom($seen);
        $target = S::tryFrom($to);
        if (! $from || ! $target || $target === S::Cancelled) {
            return;
        }
        $this->cancel();
        $this->attempt(function () use ($requests, $from, $target) {
            $this->request = $requests->move($this->request, $from, $target);
            $this->dispatch('toast', message: __('special.admin.moved', ['status' => $target->label()]));
        });
    }

    /** Opens the deposit form with the deposit asked for and today. */
    public function askDeposit(): void
    {
        if ($this->request->status !== S::Contacted || $this->request->price === null) {
            $this->addError('state', __($this->request->price === null ? 'special.admin.price_first' : 'admin.stale'));

            return;
        }
        $this->ask('deposit');
        $this->paid = Money::fromStored($this->request->deposit);
        $this->method = '';
        $this->paid_on = now()->display()->toDateString();
    }

    public function saveDeposit(SpecialOrders $orders): void
    {
        $this->paid = self::number($this->paid);
        $this->validate([
            'paid' => ['required', 'regex:'.self::amount(), 'numeric', 'gt:0', 'lte:'.($this->request->price ?? '0')],
            'method' => ['required', Rule::enum(DepositMethod::class)],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->display()->toDateString(), 'after_or_equal:'.$this->request->created_at->display()->toDateString()],
        ], [
            'paid.lte' => __('special.admin.paid_max'), 'method.*' => __('special.admin.method_pick'), 'paid_on.*' => __('special.admin.paid_on_wrong'),
        ], ['paid' => __('special.admin.paid')]);
        $this->attempt(function () use ($orders) {
            $this->request = $orders->pay($this->request, $this->paid, DepositMethod::from($this->method), $this->paid_on);
            $this->dispatch('toast', message: __('special.admin.moved', ['status' => S::Deposit->label()]));
        });
        $this->cancel();
    }

    public function refunded(SpecialOrders $orders): void
    {
        $this->attempt(function () use ($orders) {
            $this->request = $orders->refunded($this->request);
            $this->dispatch('toast', message: __('special.admin.refund_saved'));
        });
    }

    /** The product arrived and the buyer gave the address: it becomes an order to ship. */
    public function convert(SpecialOrders $orders): void
    {
        $this->area = trim($this->area);
        $this->address = trim($this->address);
        $this->note = trim($this->note);
        // The same limits as checkout (docs/06-orders.md, part 9).
        $this->validate([
            'area' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:5', 'max:120'],
            'note' => ['nullable', 'string', 'max:300'],
            'weight' => ['nullable', 'regex:/^\d{1,3}(\.\d{1,3})?$/'],
        ], ['weight.*' => __('special.admin.weight_wrong')], [
            'area' => __('admin.orders.fields.area'), 'address' => __('admin.orders.fields.address'), 'note' => __('panel.orders.note'),
        ]);
        $this->attempt(function () use ($orders) {
            $orders->convert($this->request, ['area' => $this->area, 'address' => $this->address, 'note' => $this->note], $this->grams());
            $this->request->refresh();
            $this->dispatch('toast', message: __('special.admin.converted'));
        });
    }

    public function updatedWeight(): void
    {
        $this->weight = self::number($this->weight);
    }

    /** The weight typed, or zero for nothing or a wrong one: the first price covers it. */
    private function grams(): int
    {
        return preg_match('/^\d{1,3}(\.\d{1,3})?$/', $this->weight) ? Amount::milli($this->weight) : 0;
    }

    private static function number(string $value): string
    {
        return str_replace([',', '،', '٬', ' '], '', str_replace('٫', '.', Digits::western(trim($value))));
    }

    private static function amount(): string
    {
        return '/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/';
    }

    public function cancelRequest(SpecialRequests $requests, SpecialOrders $orders): void
    {
        $reason = $this->validReason();
        $held = $this->request->held();
        if ($held) {
            $this->validate(['why' => ['required', Rule::in(SpecialRefund::WHY)]], ['why.*' => __('special.admin.why_pick')]);
        }
        $this->attempt(function () use ($requests, $orders, $reason, $held) {
            $this->request = $held ? $orders->cancel($this->request, $this->request->status, $this->why, $reason)
                : $requests->move($this->request, $this->request->status, S::Cancelled, $reason);
            $this->dispatch('toast', message: __('special.admin.moved', ['status' => S::Cancelled->label()]));
        });
        $this->cancel();
    }

    /** @return list<string> */
    protected function reasonActions(): array
    {
        return ['cancel', 'deposit'];
    }

    public function render(): View
    {
        return view('livewire.admin.special-request-show', [
            'whatsapp' => WhatsApp::link($this->request->phone, SpecialRequests::message($this->request)),
            'percent' => SpecialRequests::percent(),
            // What goes back for each reason, before the store picks one.
            'refunds' => $this->asking === 'cancel' && $this->request->held()
                ? collect(SpecialRefund::WHY)->mapWithKeys(fn (string $why) => [$why => SpecialRefund::of($this->request, $why)])->all() : [],
            'converting' => $converting = $this->request->status === S::Arrived && $this->request->order_id === null,
            'sums' => $converting ? SpecialOrders::sums($this->request, $this->grams()) : null,
        ]);
    }

    private function attempt(callable $do): void
    {
        $this->resetErrorBag();
        try {
            $do();
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
    }
}
