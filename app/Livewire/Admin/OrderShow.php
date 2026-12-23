<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Concerns\MovesShipments;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Orders\Transitions;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * One order with every shipment, its merchant, commission and net, and the buttons
 * from the transitions table (docs/06-orders.md, part 9). The delivery details can be
 * corrected, and the change is logged with old and new values.
 */
class OrderShow extends Component
{
    use AdminScreen;
    use MovesShipments;

    public const NEEDS = 'orders';

    public const DETAILS = ['name', 'phone', 'city', 'area', 'address'];

    public Order $order;

    public bool $editing = false;

    /** @var array<string, string> */
    public array $details = [];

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

    /** Confirmed with the buyer: every "new" shipment goes to its merchant (docs/15-pre-launch.md, part 20.3, D-405). */
    public function confirmOrder(Transitions $transitions): void
    {
        $this->resetErrorBag();
        try {
            $transitions->confirmOrder($this->order);
            $this->dispatch('toast', message: __('orders.confirm.confirmed'));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
        $this->shipmentsMoved();
    }

    /** The buyer could not be reached: the "new" shipments are cancelled with that reason (D-408). */
    public function cancelUnreachable(Transitions $transitions): void
    {
        $this->resetErrorBag();
        try {
            $transitions->cancelUnreachable($this->order);
            $this->dispatch('toast', message: __('orders.confirm.cancelled'));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
        $this->shipmentsMoved();
    }

    /** The confirm box: shown while a shipment waits, with the WhatsApp link and the phone's past orders (parts 20.3 and 20.4). */
    private function confirmBox(): ?array
    {
        if (! $this->order->payment_status->shownToMerchants()
            || ! $this->order->merchantOrders->contains(fn (MerchantOrder $p) => $p->status === S::New)) {
            return null;
        }
        $message = __('orders.confirm.message', [
            'name' => $this->order->name,
            'number' => $this->order->number,
            'total' => Money::fromStored($this->order->liveTotal()).' '.Currency::symbol(),
            'city' => $this->order->city,
        ]);
        $past = Order::query()->where('phone', $this->order->phone)->whereKeyNot($this->order->id)
            ->with('merchantOrders:id,order_id,status')->get(['id']);

        return [
            'whatsapp' => WhatsApp::link($this->order->phone, $message),
            'all' => $past->count(),
            // Cancelled: every shipment cancelled, whoever did it. Returned: at least one shipment returned (D-409).
            'cancelled' => $past->filter(fn (Order $o) => $o->merchantOrders->isNotEmpty()
                && $o->merchantOrders->every(fn (MerchantOrder $m) => $m->status === S::Cancelled))->count(),
            'returned' => $past->filter(fn (Order $o) => $o->merchantOrders->contains(fn (MerchantOrder $m) => $m->status === S::Returned))->count(),
        ];
    }

    public function render(): View
    {
        $this->order->loadMissing(['merchantOrders.items', 'merchantOrders.merchant', 'customer']);

        return view('livewire.admin.order-show', [
            'confirm' => $this->confirmBox(),
            // Shipments with a buyer's return request waiting (docs/15-pre-launch.md, part 29).
            'returnsWaiting' => ReturnRequest::query()->where('order_id', $this->order->id)->where('status', ReturnRequest::PENDING)->pluck('merchant_order_id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }
}
