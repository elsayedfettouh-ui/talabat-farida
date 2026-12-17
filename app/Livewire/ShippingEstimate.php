<?php

namespace App\Livewire;

use App\Models\Governorate;
use App\Models\Setting;
use App\Orders\ChosenGovernorate;
use App\Orders\Pricing;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Shipping on the product page (docs/15-pre-launch.md, part 24.2; D-425, D-426): the buyer picks a governorate
 * and sees this product's shipping as checkout would charge it, with the tax when its merchant charges tax,
 * and the delivery time. The choice is kept for the cart and checkout (part 24.3).
 */
class ShippingEstimate extends Component
{
    /** The product's merchant charges tax, so tax is added to its shipping (D-173). */
    #[Locked]
    public bool $taxed = false;

    public string $governorate = '';

    public function mount(bool $taxed = false): void
    {
        $this->taxed = $taxed;
        $this->governorate = ChosenGovernorate::get()?->name ?? '';
    }

    public function updatedGovernorate(): void
    {
        $this->governorate = ChosenGovernorate::put($this->governorate)?->name ?? '';
    }

    public function render(): View
    {
        $chosen = $this->governorate === '' ? null : Governorate::openNamed($this->governorate);
        $fee = null;
        if ($chosen) {
            $minor = Money::toMinor(Money::fromStored($chosen->shipping_fee));
            $fee = Money::format($minor + ($this->taxed ? Pricing::tax($minor, (string) Setting::read('tax_rate', '0.00')) : 0));
        }

        return view('livewire.shipping-estimate', [
            'governorates' => Governorate::forCheckout(),
            'chosen' => $chosen,
            'fee' => $fee,
        ]);
    }
}
