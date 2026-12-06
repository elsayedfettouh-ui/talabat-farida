<?php

namespace App\Livewire\Merchant;

use App\Enums\MerchantPermission;
use App\Livewire\Concerns\MovesShipments;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\MerchantOrder;
use App\Orders\Transitions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The merchant's own shipment of one order (docs/06-orders.md, part 10): the buyer's
 * delivery details, the lines, totals, commission and net. Never the other shipments
 * or the whole order's total. The buttons need the "order_status" permission.
 */
class OrderShow extends Component
{
    use MerchantScreen;
    use MovesShipments;

    #[Locked]
    public int $partId;

    public function mount(MerchantOrder $part): void
    {
        $this->partId = $part->id;
    }

    protected function actor(): string
    {
        return Transitions::MERCHANT;
    }

    protected function shipment(int $id): MerchantOrder
    {
        $user = $this->user('order_status');
        abort_unless($id === $this->partId, 404);

        return MerchantOrder::query()->shownToMerchant()->where('merchant_id', $user->merchant_id)->findOrFail($id);
    }

    protected function shipmentsMoved(): void {}

    public function render(): View
    {
        $user = $this->user('orders');
        $part = MerchantOrder::query()->shownToMerchant()->where('merchant_id', $user->merchant_id)->with(['order', 'items'])->findOrFail($this->partId);

        return view('livewire.merchant.order-show', [
            'part' => $part,
            'order' => $part->order,
            'canMove' => $user->allows(MerchantPermission::OrderStatus),
        ]);
    }
}
