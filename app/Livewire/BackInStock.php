<?php

namespace App\Livewire;

use App\Account\Customer;
use App\Catalog\Catalog;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Stock\StockAlerts;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Tell me when it is back", in the place of "add to cart" on the product page (docs/15-pre-launch.md, part 48, D-533).
 * One click for a buyer signed in with Google; a guest leaves an Egyptian mobile number.
 */
class BackInStock extends Component
{
    /** Numbers one address may leave in an hour. */
    public const MAX = 10;

    #[Locked]
    public string $sku = '';

    public string $phone = '';

    /** @var list<string> The variants this buyer already waits for. */
    #[Locked]
    public array $asked = [];

    public function mount(Catalog $catalog, Customer $customer): void
    {
        $product = $catalog->find($this->sku);
        if ($product && $customer->check()) {
            $this->asked = StockAlert::query()->where('customer_id', $customer->user()->id)
                ->join('product_variants', 'product_variants.id', '=', 'stock_alerts.product_variant_id')
                ->where('product_variants.product_id', $product->id)->pluck('product_variants.sku')->all();
        }
    }

    /** @param  ?string  $variant  The variant picked on the product page. */
    public function ask(Catalog $catalog, Customer $customer, ?string $variant = null): void
    {
        $this->resetErrorBag();
        $product = $catalog->find($this->sku);
        if ($product && $variant !== null && $variant !== $this->sku) {
            $product = $product->hasVariant($variant) ? $product->withVariant($variant) : null;
        }
        $id = $product ? ProductVariant::query()->where('sku', $product->sku)->value('id') : null;
        if (! $id) {
            $this->dispatch('toast', message: __('store.wishlist.unavailable'));

            return;
        }
        if ($product->inStock()) {
            $this->dispatch('toast', message: __('alerts.back'));

            return;
        }

        if ($customer->email()) {
            StockAlerts::ask($id, $customer->user()->id);
        } else {
            $this->phone = Digits::phone($this->phone);
            if (! preg_match(Digits::PHONE_PATTERN, $this->phone)) {
                $this->addError('phone', __('store.track.errors.phone'));

                return;
            }
            $key = 'stock-alert:'.request()->ip();
            if (RateLimiter::tooManyAttempts($key, self::MAX)) {
                $this->addError('phone', __('alerts.too_many'));

                return;
            }
            RateLimiter::hit($key, 3600);
            StockAlerts::ask($id, null, $this->phone);
        }
        $this->asked = array_values(array_unique([...$this->asked, $product->sku]));
    }

    public function render(Customer $customer): View
    {
        return view('livewire.back-in-stock', ['email' => $customer->email()]);
    }
}
