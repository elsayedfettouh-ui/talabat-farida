<?php

namespace App\Livewire\Admin;

use App\Admin\Commission;
use App\Admin\ProductReview as Review;
use App\Admin\StaleState;
use App\Enums\ProductStatus;
use App\Http\Middleware\AdminCan;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Livewire\Admin\Concerns\AsksReason;
use App\Livewire\Admin\Concerns\PicksCommission;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Review of a merchant product with its commission (docs/08-admin.md, part 2.5).
 * The commission field starts from the product's own, or the store default (D-099).
 */
class ProductReview extends Component
{
    use AdminScreen;
    use AsksReason;
    use PicksCommission;

    public const NEEDS = 'review';

    public Product $product;

    public function mount(): void
    {
        $this->fillCommission($this->product);
    }

    public function approve(): void
    {
        $commission = $this->commission();
        $this->run(fn () => Review::approve($this->product, $commission), 'admin.products.approved');
    }

    public function reject(): void
    {
        $reason = $this->validReason();
        $this->run(fn () => Review::reject($this->product, $reason), 'admin.products.rejected');
    }

    public function suspend(): void
    {
        $reason = $this->validReason();
        $this->run(fn () => Review::suspend($this->product, $reason), 'admin.products.suspended');
    }

    public function reactivate(): void
    {
        $this->run(fn () => Review::reactivate($this->product), 'admin.products.reactivated');
    }

    public function saveCommission(): void
    {
        AdminCan::check('money');
        $commission = $this->commission();
        $this->run(fn () => Review::setCommission($this->product, $commission), 'admin.products.commission_saved');
    }

    protected function reasonActions(): array
    {
        return ['reject', 'suspend'];
    }

    private function commission(): Commission
    {
        $this->guardCommission($this->product);
        $this->validate(Commission::rules($this->commission_type), [], [
            'commission_type' => __('admin.commission_type'),
            'commission_value' => __('admin.commission_value'),
        ]);

        return Commission::fromInput($this->commission_type, $this->commission_value);
    }

    private function run(callable $action, string $done): void
    {
        try {
            $action();
        } catch (StaleState $e) {
            $this->product->refresh();
            $this->addError('state', $e->getMessage());

            return;
        }
        $this->cancel();
        $this->dispatch('toast', message: __($done));
    }

    public function render(): View
    {
        $this->product->load(['merchant', 'category' => fn ($q) => $q->withTrashed(), 'options.values', 'variants.optionValue1', 'variants.optionValue2', 'images', 'pendingRevision']);

        return view('livewire.admin.product-review', [
            'S' => ProductStatus::class,
        ]);
    }
}
