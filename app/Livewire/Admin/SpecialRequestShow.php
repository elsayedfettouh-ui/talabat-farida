<?php

namespace App\Livewire\Admin;

use App\Admin\StaleState;
use App\Enums\SpecialRequestStatus as S;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\AsksReason;
use App\Models\SpecialRequest;
use App\Orders\SpecialRequests;
use App\Support\Currency;
use App\Support\Digits;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** One special request: the WhatsApp message, the price with its deposit, and the state (docs/15-pre-launch.md, part 58, D-547, D-548). */
class SpecialRequestShow extends Component
{
    use AdminScreen;
    use AsksReason;

    public const NEEDS = 'orders';

    public SpecialRequest $request;

    public string $price = '';

    public function mount(): void
    {
        $this->price = $this->request->price === null ? '' : Money::fromStored($this->request->price);
    }

    public function savePrice(SpecialRequests $requests): void
    {
        $this->price = str_replace([',', '،', ' '], '', Digits::western(trim($this->price)));
        $this->validate(
            ['price' => ['required', 'regex:/^\d{1,9}(\.\d{1,'.Currency::decimals().'})?$/', 'numeric', 'gt:0']],
            [], ['price' => __('special.admin.price')],
        );
        $this->attempt(function () use ($requests) {
            $this->request = $requests->quote($this->request, $this->price);
            $this->price = Money::fromStored($this->request->price);
            $this->dispatch('toast', message: __('special.admin.price_saved'));
        });
    }

    /** @param  string  $seen  The state the page showed. */
    public function move(string $seen, string $to, SpecialRequests $requests): void
    {
        $from = S::tryFrom($seen);
        $target = S::tryFrom($to);
        if (! $from || ! $target || $target === S::Cancelled) {
            return;
        }
        $this->cancel();
        $this->attempt(function () use ($requests, $from, $target) {
            $this->request = $requests->move($this->request, $from, $target);
            $this->dispatch('toast', message: __('special.admin.moved', ['status' => $target->label()]));
        });
    }

    public function cancelRequest(SpecialRequests $requests): void
    {
        $reason = $this->validReason();
        $this->attempt(function () use ($requests, $reason) {
            $this->request = $requests->move($this->request, $this->request->status, S::Cancelled, $reason);
            $this->dispatch('toast', message: __('special.admin.moved', ['status' => S::Cancelled->label()]));
        });
        $this->cancel();
    }

    /** @return list<string> */
    protected function reasonActions(): array
    {
        return ['cancel'];
    }

    public function render(): View
    {
        return view('livewire.admin.special-request-show', [
            'whatsapp' => WhatsApp::link($this->request->phone, SpecialRequests::message($this->request)),
            'percent' => SpecialRequests::percent(),
        ]);
    }

    private function attempt(callable $do): void
    {
        $this->resetErrorBag();
        try {
            $do();
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());
        }
    }
}
