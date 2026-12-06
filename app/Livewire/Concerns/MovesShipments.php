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
 * Shipping opens a box for the carrier and tracking number, both optional, and they can be
 * changed while the shipment is on its way (D-145, docs/07-payments-shipping.md, part 8).
 */
trait MovesShipments
{
    /** Tracking numbers: English letters, digits and dashes. */
    public const TRACKING_PATTERN = '/^[A-Za-z0-9-]+$/';

    #[Locked]
    public ?int $askPart = null;

    /** The status asked for, or "track" to change the carrier and number. */
    #[Locked]
    public ?string $askTo = null;

    #[Locked]
    public ?string $askSeen = null;

    public string $reason = '';

    public string $carrier = '';

    public string $trackingNumber = '';

    /** Who presses the buttons: Transitions::ADMIN or Transitions::MERCHANT. */
    abstract protected function actor(): string;

    /** The shipment, only if this page may move it; 404 otherwise. */
    abstract protected function shipment(int $id): MerchantOrder;

    public function move(Transitions $transitions, int $part, string $seen, string $to): void
    {
        [$seenStatus, $toStatus] = [S::tryFrom($seen) ?? abort(400), S::tryFrom($to) ?? abort(400)];
        $shipment = $this->shipment($part);
        $this->resetErrorBag();

        if (in_array($toStatus, [S::Cancelled, S::Returned], true) || ($toStatus === S::Shipped && $seenStatus === S::New)) {
            [$this->askPart, $this->askSeen, $this->askTo, $this->reason, $this->carrier, $this->trackingNumber] = [$shipment->id, $seen, $to, '', '', ''];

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

    /** "Shipped", with the optional carrier and tracking number. */
    public function confirmShip(Transitions $transitions): void
    {
        if ($this->askPart === null || $this->askTo !== S::Shipped->value) {
            return;
        }
        $this->validateTracking();

        $this->apply($transitions, $this->shipment($this->askPart), S::from($this->askSeen), S::Shipped, null, $this->trackingInput());
    }

    /** Opens the carrier and number box of a shipment on its way. */
    public function editTracking(int $part): void
    {
        $shipment = $this->shipment($part);
        $this->resetErrorBag();
        [$this->askPart, $this->askSeen, $this->askTo] = [$shipment->id, $shipment->status->value, 'track'];
        [$this->carrier, $this->trackingNumber] = [(string) $shipment->carrier, (string) $shipment->tracking_number];
    }

    public function saveTracking(Transitions $transitions): void
    {
        if ($this->askPart === null || $this->askTo !== 'track') {
            return;
        }
        $this->validateTracking();
        try {
            $transitions->track($this->shipment($this->askPart), $this->trackingInput(), $this->actor());
            $this->dispatch('toast', message: __('payments.tracking.saved'));
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
        $this->forget();
        $this->shipmentsMoved();
    }

    public function stopAsking(): void
    {
        $this->forget();
        $this->resetErrorBag();
    }

    private function validateTracking(): void
    {
        [$this->carrier, $this->trackingNumber] = [trim($this->carrier), trim($this->trackingNumber)];
        $this->validate([
            'carrier' => ['nullable', 'string', 'max:50'],
            'trackingNumber' => ['nullable', 'string', 'max:50', 'regex:'.self::TRACKING_PATTERN],
        ], ['trackingNumber.*' => __('payments.tracking.invalid')], ['carrier' => __('payments.tracking.carrier')]);
    }

    /** @return array{carrier: string, tracking_number: string} */
    private function trackingInput(): array
    {
        return ['carrier' => $this->carrier, 'tracking_number' => $this->trackingNumber];
    }

    private function forget(): void
    {
        [$this->askPart, $this->askSeen, $this->askTo, $this->reason, $this->carrier, $this->trackingNumber] = [null, null, null, '', '', ''];
    }

    private function apply(Transitions $transitions, MerchantOrder $shipment, S $seen, S $to, ?string $reason, array $tracking = []): void
    {
        try {
            $transitions->move($shipment, $seen, $to, $this->actor(), $reason, $tracking);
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
