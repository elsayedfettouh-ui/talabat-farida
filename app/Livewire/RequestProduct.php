<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Catalog\Catalog;
use App\Livewire\Concerns\AsksFromTheGulf;
use App\Models\Governorate;
use App\Orders\SpecialRequests;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Order it for me", in the place of "add to cart" on a store product that ran out and is sold on request
 * (docs/15-pre-launch.md, part 58.7, D-551). It makes a special request with the product's price in it.
 */
class RequestProduct extends Component
{
    use AsksFromTheGulf;

    /** Requests one address may send in an hour, with the ones of the free form. */
    public const MAX = SpecialRequestForm::MAX;

    /** Pieces in one request. */
    public const MAX_QTY = 20;

    #[Locked]
    public string $sku = '';

    public string $qty = '1';

    public function mount(Customer $customer): void
    {
        $this->mountAsker($customer);
    }

    /** @param  ?string  $variant  The variant picked on the product page. */
    public function send(Catalog $catalog, SpecialRequests $requests, ?string $variant = null)
    {
        $this->cleanAsker();
        $this->qty = trim(Digits::western($this->qty));
        $this->validate(
            ['qty' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QTY]] + $this->askerRules(),
            ['qty.*' => __('special.errors.qty', ['max' => self::MAX_QTY])] + $this->askerErrors(),
        );

        $product = $catalog->find($this->sku);
        if ($product && $variant !== null && $variant !== $this->sku) {
            $product = $product->hasVariant($variant) ? $product->withVariant($variant) : null;
        }
        if (! $product || ! $product->onRequest()) {
            $this->addError('send', __($product?->inStock() ? 'alerts.back' : 'store.wishlist.unavailable'));

            return null;
        }
        if ($this->tooMany()) {
            return null;
        }

        $request = $requests->sendProduct($product, (int) $this->qty, $this->asker());
        $this->countIt();
        session()->flash('special.sent', true);

        return $this->redirect(route('request.show', $request->number));
    }

    public function render(): View
    {
        return view('livewire.request-product', ['governorates' => Governorate::forCheckout(), 'percent' => SpecialRequests::percent()]);
    }
}
