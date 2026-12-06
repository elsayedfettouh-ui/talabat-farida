<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Concerns\MovesShipments;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\Refund;
use App\Orders\Transitions;
use App\Payments\Refunder;
use App\Support\Amount;
use App\Support\Digits;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One order with every shipment, its merchant, commission and net, and the buttons
 * from the transitions table (docs/06-orders.md, part 9). The delivery details can be
 * corrected, and the change is logged with old and new values.
 */
class OrderShow extends Component
{
    use MovesShipments;

    public const DETAILS = ['name', 'phone', 'city', 'area', 'address'];

    public Order $order;

    public bool $editing = false;

    /** @var array<string, string> */
    public array $details = [];

    #[Locked]
    public ?int $refundPart = null;

    public string $refundAmount = '';

    public string $refundReason = '';

    protected function actor(): string
    {
        return Transitions::ADMIN;
    }

    protected function shipment(int $id): MerchantOrder
    {
        return $this->order->merchantOrders()->findOrFail($id);
    }

    protected function shipmentsMoved(): void
    {
        $this->order->refresh();
        $this->order->unsetRelation('merchantOrders');
        $this->order->unsetRelation('payments');
    }

    public function edit(): void
    {
        $this->details = $this->order->only(self::DETAILS);
        $this->editing = true;
        $this->resetErrorBag();
    }

    public function closeEdit(): void
    {
        $this->editing = false;
        $this->resetErrorBag();
    }

    public function saveDetails(): void
    {
        $this->details = array_map(fn ($v) => trim((string) $v), array_intersect_key($this->details, array_flip(self::DETAILS)) + array_fill_keys(self::DETAILS, ''));
        $this->details['phone'] = Digits::phone($this->details['phone']);
        // The same limits as checkout (docs/06-orders.md, part 9).
        $this->validate([
            'details.name' => ['required', 'string', 'min:3', 'max:100'],
            'details.phone' => ['required', 'regex:'.Digits::PHONE_PATTERN],
            'details.city' => ['required', 'string', 'min:2', 'max:100'],
            'details.area' => ['required', 'string', 'min:2', 'max:100'],
            'details.address' => ['required', 'string', 'min:5', 'max:120'],
        ], [], collect(self::DETAILS)->mapWithKeys(fn ($f) => ['details.'.$f => __('admin.orders.fields.'.$f)])->all());

        DB::transaction(function () {
            $order = Order::query()->whereKey($this->order->id)->lockForUpdate()->firstOrFail();
            $changes = [];
            foreach (self::DETAILS as $field) {
                if ($order->{$field} !== $this->details[$field]) {
                    $changes[__('admin.orders.fields.'.$field)] = [$order->{$field}, $this->details[$field]];
                }
            }
            if ($changes) {
                $order->forceFill($this->details)->save();
                Audit::record('order.details', $order, $changes);
            }
        });

        $this->order->refresh();
        $this->editing = false;
        $this->dispatch('toast', message: __('admin.saved'));
    }

    /** Opens the refund box under a returned shipment of a paid order (D-143). */
    public function askRefund(int $part): void
    {
        $shipment = $this->shipment($part);
        $this->resetErrorBag();
        if ($shipment->status !== S::Returned || ! $this->order->fresh()->payment_status->isPaid()) {
            return;
        }
        $this->refundPart = $shipment->id;
        $this->refundAmount = Money::fromStored(Refunder::leftOfPart($shipment));
        $this->refundReason = '';
    }

    public function closeRefund(): void
    {
        [$this->refundPart, $this->refundAmount, $this->refundReason] = [null, '', ''];
        $this->resetErrorBag();
    }

    public function confirmRefund(Refunder $refunder): void
    {
        if ($this->refundPart === null) {
            return;
        }
        $shipment = $this->shipment($this->refundPart);
        $this->refundAmount = trim(Digits::western($this->refundAmount));
        $this->refundReason = trim($this->refundReason);
        $left = Refunder::leftOfPart($shipment);
        $this->validate([
            'refundAmount' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/', function ($attribute, $value, $fail) use ($left) {
                if (Amount::milli($value) <= 0 || Amount::milli($value) > Amount::milli($left)) {
                    $fail(__('admin.orders.refund_range', ['max' => Money::fromStored($left)]));
                }
            }],
            'refundReason' => ['nullable', 'string', 'max:255'],
        ], [], ['refundAmount' => __('admin.orders.refund_amount'), 'refundReason' => __('admin.orders.refund_reason')]);
        if ($shipment->status !== S::Returned) {
            $this->addError('state', __('orders.changed'));

            return;
        }

        try {
            $refund = $refunder->returned($shipment, $this->refundAmount, $this->refundReason ?: null, Auth::guard('admin')->user());
            Audit::record('order.refund', $this->order, [
                __('orders.shipment', ['n' => $this->position($shipment)]).' — '.$shipment->merchant->trade_name => ['', Money::fromStored($refund->amount)],
            ], $this->refundReason ?: null);
            $refund->status === Refund::SUCCEEDED
                ? $this->dispatch('toast', message: __('admin.orders.refund_done'))
                : $this->addError('state', __('admin.orders.refund_failed'));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
        $this->closeRefundBox();
    }

    /** Asks the gateway again for a refund that failed (part 7). */
    public function retryRefund(int $refund, Refunder $refunder): void
    {
        $row = Refund::query()->whereKey($refund)->whereIn('payment_id', $this->order->payments()->select('id'))->firstOrFail();
        $this->resetErrorBag();
        try {
            $row = $refunder->retry($row);
            Audit::record('order.refund_retry', $this->order, [__('admin.orders.refund_amount') => ['', Money::fromStored($row->amount)]]);
            $row->status === Refund::SUCCEEDED
                ? $this->dispatch('toast', message: __('admin.orders.refund_done'))
                : $this->addError('state', __('admin.orders.refund_failed'));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
        $this->order->refresh();
    }

    private function closeRefundBox(): void
    {
        [$this->refundPart, $this->refundAmount, $this->refundReason] = [null, '', ''];
        $this->order->refresh();
    }

    private function position(MerchantOrder $part): int
    {
        return $this->order->merchantOrders()->where('id', '<=', $part->id)->count();
    }

    public function render(): View
    {
        $this->order->loadMissing(['merchantOrders.items', 'merchantOrders.merchant', 'customer', 'payments.refunds.admin', 'payments.refunds.merchantOrder']);

        return view('livewire.admin.order-show');
    }
}
