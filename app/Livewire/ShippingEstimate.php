<?php

namespace App\Livewire;

use App\Models\Governorate;
use App\Models\Product;
use App\Models\Setting;
use App\Orders\ChosenGovernorate;
use App\Orders\Pricing;
use App\Orders\ShippingRates;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Shipping on the product page (docs/15-pre-launch.md, part 24.2; D-425, D-426): the buyer picks a governorate
 * and sees the shipping of one piece as checkout would charge it, by its weight and its merchant's price, with the tax when its merchant charges tax,
 * and the delivery time. The choice is kept for the cart and checkout (part 24.3).
 */
class ShippingEstimate extends Component
{
    /** The product's merchant charges tax, so tax is added to its shipping (D-173). */
    #[Locked]
    public bool $taxed = false;

    /** Its weight and its merchant are read from it, so the merchant stays out of the page (D-036). */
    #[Locked]
    public ?int $productId = null;

    public string $governorate = '';

    public function mount(bool $taxed = false, ?int $productId = null): void
    {
        $this->taxed = $taxed;
        $this->productId = $productId;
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
        $product = $chosen && $this->productId ? Product::query()->find($this->productId) : null;
        $merchant = $product?->merchant_id ?? 0;
        $rate = $chosen ? ShippingRates::to($chosen, [$merchant])[$merchant] : null;
        if ($rate?->delivers) {
            $minor = $rate->forGrams($product ? ShippingRates::grams($product) : 0);
            $fee = Money::format($minor + ($this->taxed ? Pricing::tax($minor, (string) Setting::read('tax_rate', '0.00')) : 0));
        }

        return view('livewire.shipping-estimate', [
            'governorates' => Governorate::forCheckout(),
            'chosen' => $chosen,
            'rate' => $rate,
            'fee' => $fee,
        ]);
    }
}
