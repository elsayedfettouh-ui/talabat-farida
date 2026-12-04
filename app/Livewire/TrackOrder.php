<?php

namespace App\Livewire;

use App\Catalog\Catalog;
use App\Orders\OrderStore;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Guest tracking by order number + the phone used at checkout (D-014).
 * One message when they don't match, without saying which one is wrong.
 */
class TrackOrder extends Component
{
    public string $no = '';

    public string $phone = '';

    public function mount(?string $no = null): void
    {
        $this->no = (string) $no;
    }

    public function track(OrderStore $orders, Catalog $catalog)
    {
        $this->no = Digits::western(trim($this->no));
        $this->phone = Digits::phone($this->phone);
        $this->resetErrorBag();
        $this->dispatch('form-checked');

        if (! preg_match('/^\d{1,12}$/', $this->no)) {
            $this->addError('no', __('store.track.errors.no'));
        }
        if (! preg_match(Digits::PHONE_PATTERN, $this->phone)) {
            $this->addError('phone', __('store.track.errors.phone'));
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        if (app()->isLocal()) {
            $orders->addDemoOrders($catalog, OrderStore::DEMO_PHONE);
        }

        $order = $orders->find($this->no, $this->phone);
        if (! $order) {
            $this->addError('track', __('store.track.errors.not_found'));

            return;
        }

        $orders->allowTracking($order);

        return $this->redirect(route('track', $order->no));
    }

    public function render(): View
    {
        return view('livewire.track-order');
    }
}
