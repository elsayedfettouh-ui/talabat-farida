<?php

namespace App\Livewire;

use App\Orders\BuyerOrders;
use App\Orders\SpecialRequests;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Guest tracking by order number + the phone used at checkout (D-014).
 * One message when they don't match, without saying which one is wrong.
 * At most 10 tries a minute from one address (docs/06-orders.md, part 12).
 */
class TrackOrder extends Component
{
    public string $no = '';

    public string $phone = '';

    public function mount(?string $no = null): void
    {
        $this->no = (string) $no;
    }

    public function track(BuyerOrders $orders, SpecialRequests $requests)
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
            return null;
        }

        $key = 'track:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('track', __('store.track.errors.too_many'));

            return null;
        }
        RateLimiter::hit($key, 60);

        $order = $orders->find((int) $this->no, $this->phone);
        // Special requests count with the orders, so the same form opens them (docs/15-pre-launch.md, part 58, D-546).
        if (! $order && ($request = $requests->find((int) $this->no, $this->phone))) {
            return $this->redirect(route('request.show', $request->number));
        }
        if (! $order) {
            $this->addError('track', __('store.track.errors.not_found'));

            return null;
        }

        return $this->redirect(route('track', $order->number));
    }

    public function render(): View
    {
        return view('livewire.track-order');
    }
}
