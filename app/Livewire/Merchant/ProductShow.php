<?php

namespace App\Livewire\Merchant;

use App\Admin\StaleState;
use App\Enums\ReviewStatus;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Merchant\ProductSubmit;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One of the merchant's products: the approved version, its status and reason,
 * the commission, and the buttons for its status (docs/13-merchant.md, part 3.3).
 */
class ProductShow extends Component
{
    use MerchantScreen;

    #[Locked]
    public int $productId;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;
    }

    public function withdraw(): void
    {
        $this->run(fn ($user, $product) => ProductSubmit::withdraw($user, $product), 'merchant.products.withdrawn');
    }

    public function delete()
    {
        if ($this->run(fn ($user, $product) => ProductSubmit::delete($user, $product), null)) {
            session()->flash('toast', __('merchant.products.deleted'));

            return $this->redirect(route('merchant.products'));
        }

        return null;
    }

    private function run(callable $action, ?string $done): bool
    {
        $user = $this->user('products');
        try {
            $action($user, $this->product());
        } catch (StaleState $e) {
            $this->addError('state', $e->getMessage());

            return false;
        }
        if ($done) {
            $this->dispatch('toast', message: __($done));
        }

        return true;
    }

    private function product(): Product
    {
        $user = $this->user('products');

        return Product::query()->where('merchant_id', $user->merchant_id)->findOrFail($this->productId);
    }

    public function render(): View
    {
        $product = $this->product()->load(['category' => fn ($q) => $q->withTrashed(), 'images', 'variants.optionValue1', 'variants.optionValue2', 'options.values', 'pendingRevision']);
        $last = $product->revisions()->latest('id')->first();

        return view('livewire.merchant.product-show', [
            'product' => $product,
            'lastRejected' => ! $product->pendingRevision && $last?->status === ReviewStatus::Rejected ? $last : null,
        ]);
    }
}
