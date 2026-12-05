<?php

namespace App\Livewire;

use App\Admin\StaleState;
use App\Orders\BuyerOrders;
use App\Orders\Transitions;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Cancel order" for the buyer while nothing has shipped (docs/06-orders.md, part 6, D-124).
 * Shown on the account order page and on tracking after number and phone.
 */
class CancelOrder extends Component
{
    #[Locked]
    public int $number;

    public function cancel(BuyerOrders $orders, Transitions $transitions)
    {
        $order = $orders->open($this->number) ?? abort(404);
        try {
            $transitions->cancelByBuyer($order);
        } catch (StaleState $e) {
            $this->addError('cancel', $e->getMessage());

            return null;
        }
        session()->flash('toast', __('store.orders.cancelled'));

        return $this->redirect(url()->previous());
    }

    public function render(BuyerOrders $orders): View
    {
        return view('livewire.cancel-order', ['order' => $orders->open($this->number)]);
    }
}
