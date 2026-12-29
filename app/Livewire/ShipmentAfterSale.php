<?php

namespace App\Livewire;

use App\Admin\StaleState;
use App\Enums\MerchantOrderStatus as S;
use App\Models\Order;
use App\Models\ProductRating;
use App\Models\ReturnRequest;
use App\Orders\BuyerOrders;
use App\Orders\Ratings;
use App\Orders\ReturnRequests;
use App\Orders\Transitions;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Under each delivered shipment on the tracking page and the account order page: "request a return"
 * and "rate the product" (docs/15-pre-launch.md, parts 29 and 30). Whoever may open the order may use
 * them (D-458, D-461), so every action opens the order again through BuyerOrders.
 */
class ShipmentAfterSale extends Component
{
    #[Locked]
    public int $number;

    #[Locked]
    public int $partId;

    public bool $asking = false;

    /** @var list<int|string> */
    public array $items = [];

    public string $reason = '';

    public string $note = '';

    public ?int $rating = null;

    public int $stars = 0;

    public string $comment = '';

    public function ask(): void
    {
        $this->resetErrorBag();
        $this->rating = null;
        $this->asking = true;
        $this->items = [];
        $this->reason = '';
        $this->note = '';
    }

    public function sendReturn(BuyerOrders $orders, ReturnRequests $returns): void
    {
        $this->note = trim($this->note);
        $order = $this->order($orders);
        $part = $order->merchantOrders->firstWhere('id', $this->partId) ?? abort(404);
        $this->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['integer'],
            'reason' => ['required', Rule::in(ReturnRequest::reasons($part))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], __('returns.fields'));
        try {
            $returns->ask($order, $this->partId, array_map('intval', $this->items), $this->reason, $this->note);
        } catch (StaleState $e) {
            $this->addError('return', $e->getMessage());

            return;
        }
        $this->asking = false;
        $this->dispatch('toast', message: __('returns.sent'));
    }

    public function rate(int $itemId): void
    {
        $this->resetErrorBag();
        $this->asking = false;
        $this->rating = $itemId;
        $this->stars = 0;
        $this->comment = '';
    }

    public function sendRating(BuyerOrders $orders, Ratings $ratings): void
    {
        $this->comment = trim($this->comment);
        $this->validate([
            'stars' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [], __('ratings.fields'));
        try {
            $ratings->rate($this->order($orders), (int) $this->rating, $this->stars, $this->comment);
        } catch (StaleState $e) {
            $this->addError('rating', $e->getMessage());

            return;
        }
        $this->rating = null;
        $this->dispatch('toast', message: __('ratings.sent'));
    }

    public function close(): void
    {
        $this->resetErrorBag();
        $this->asking = false;
        $this->rating = null;
    }

    public function render(BuyerOrders $orders): View
    {
        $order = $this->order($orders);
        $part = $order->merchantOrders->firstWhere('id', $this->partId) ?? abort(404);
        $delivered = $part->status === S::Delivered;

        return view('livewire.shipment-after-sale', [
            'part' => $part,
            'canAsk' => ReturnRequests::canAsk($part),
            'request' => ReturnRequest::query()->where('merchant_order_id', $part->id)->latest('id')->first(),
            'ratings' => $delivered ? ProductRating::query()->whereIn('order_item_id', $part->items->modelKeys())->get()->keyBy('order_item_id') : collect(),
            'delivered' => $delivered,
            'daysLeft' => $delivered && Transitions::inReturnWindow($part)
                ? max(1, (int) ceil(now()->diffInDays($part->delivered_at->copy()->addDays(Transitions::RETURN_DAYS)))) : 0,
        ]);
    }

    private function order(BuyerOrders $orders): Order
    {
        return $orders->open($this->number) ?? abort(404);
    }
}
