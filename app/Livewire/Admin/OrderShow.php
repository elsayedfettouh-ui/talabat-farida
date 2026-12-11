<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Concerns\MovesShipments;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Orders\Transitions;
use App\Support\Digits;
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
    use MovesShipments;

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

    private function position(MerchantOrder $part): int
    {
        return $this->order->merchantOrders()->where('id', '<=', $part->id)->count();
    }

    public function render(): View
    {
        $this->order->loadMissing(['merchantOrders.items', 'merchantOrders.merchant', 'customer']);

        return view('livewire.admin.order-show');
    }
}
