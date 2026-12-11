<?php

namespace App\Livewire\Concerns;

use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Models\MerchantOrder;
use App\Orders\Transitions;
use Livewire\Attributes\Locked;

/**
 * Status buttons for one shipment, shared by the admin and merchant order pages
 * (docs/06-orders.md, parts 3 and 6). Each button sends the status the page showed, so a
 * shipment someone else moved first is refused (StaleState) and nothing changes.
 * Cancel and return first open a reason box: required, up to 255 characters.
 * "Shipped" changes the status only, without carrier or tracking number (D-233).
 */
trait MovesShipments
{
    #[Locked]
    public ?int $askPart = null;

    /** The status asked for: cancelled or returned. */
    #[Locked]
    public ?string $askTo = null;

    #[Locked]
    public ?string $askSeen = null;

    public string $reason = '';

    /** Who presses the buttons: Transitions::ADMIN or Transitions::MERCHANT. */
    abstract protected function actor(): string;

    /** The shipment, only if this page may move it; 404 otherwise. */
    abstract protected function shipment(int $id): MerchantOrder;

    public function move(Transitions $transitions, int $part, string $seen, string $to): void
    {
        [$seenStatus, $toStatus] = [S::tryFrom($seen) ?? abort(400), S::tryFrom($to) ?? abort(400)];
        $shipment = $this->shipment($part);
        $this->resetErrorBag();

        if (in_array($toStatus, [S::Cancelled, S::Returned], true)) {
            [$this->askPart, $this->askSeen, $this->askTo, $this->reason] = [$shipment->id, $seen, $to, ''];

            return;
        }

        $this->apply($transitions, $shipment, $seenStatus, $toStatus, null);
    }

    public function confirmReason(Transitions $transitions): void
    {
        if ($this->askPart === null || ! in_array($this->askTo, [S::Cancelled->value, S::Returned->value], true)) {
            return;
        }
        $this->reason = trim($this->reason);
        $this->validate(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => __('orders.reason_required'),
            'reason.max' => __('orders.reason_max'),
        ]);

        $this->apply($transitions, $this->shipment($this->askPart), S::from($this->askSeen), S::from($this->askTo), $this->reason);
    }

    public function stopAsking(): void
    {
        $this->forget();
        $this->resetErrorBag();
    }

    private function forget(): void
    {
        [$this->askPart, $this->askSeen, $this->askTo, $this->reason] = [null, null, null, ''];
    }

    private function apply(Transitions $transitions, MerchantOrder $shipment, S $seen, S $to, ?string $reason): void
    {
        try {
            $transitions->move($shipment, $seen, $to, $this->actor(), $reason);
            $this->dispatch('toast', message: __('orders.moved', ['status' => $to->label()]));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
        $this->forget();
        $this->shipmentsMoved();
    }

    /** Reload what the page shows after a move. */
    abstract protected function shipmentsMoved(): void;
}
