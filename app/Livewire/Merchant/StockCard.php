<?php

namespace App\Livewire\Merchant;

use App\Enums\AdminPermission;
use App\Enums\MerchantPermission;
use App\Livewire\Admin\StockCard as AdminCard;
use App\Livewire\Concerns\DateRange;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockRequest;
use App\Notifications\Inbox;
use App\Stock\ItemCard;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The item card of one of this store's variants (D-284). Stock in and out is a request that waits for the
 * super admin (D-287, docs/16-reports.md, part 5.5); the quantity changes when it is approved.
 */
class StockCard extends Component
{
    use DateRange;
    use MerchantScreen;

    #[Locked]
    public int $variantId;

    public string $type = StockMovement::IN;

    public string $qty = '';

    public string $reason = '';

    public function mount(ProductVariant $variant): void
    {
        $this->variantId = $variant->id;
        $this->variant();
        $this->mountRange();
    }

    public function send(): void
    {
        $user = $this->user(MerchantPermission::Products->value);
        $variant = $this->variant();
        abort_if($variant->trashed(), 404);
        $this->qty = trim(Digits::western($this->qty));
        $this->reason = trim($this->reason);
        $this->validate(AdminCard::rules(), [], AdminCard::names());
        // Checked again on approval, as sales may take some first.
        if ($this->type === StockMovement::OUT && (int) $this->qty > $variant->qty) {
            $this->addError('qty', __('stock.short', ['qty' => $variant->qty]));

            return;
        }

        StockRequest::query()->create([
            'product_variant_id' => $variant->id,
            'type' => $this->type,
            'qty' => (int) $this->qty,
            'reason' => $this->reason,
            'merchant_user_id' => $user->id,
            'status' => StockRequest::PENDING,
        ]);
        app(Inbox::class)->admins('notifications.admin.stock_request', ['name' => $variant->product->merchant->trade_name, 'sku' => $variant->sku], route('admin.stock-requests', absolute: false), AdminPermission::Review);

        [$this->qty, $this->reason] = ['', ''];
        $this->dispatch('toast', message: __('stock.add.sent'));
    }

    /** One of this store's variants, deleted ones too; another store's is a 404. */
    private function variant(): ProductVariant
    {
        $user = $this->user(MerchantPermission::Products->value);
        $variant = ProductVariant::withTrashed()->with(['product.merchant', 'optionValue1', 'optionValue2'])->findOrFail($this->variantId);
        abort_if($variant->product?->merchant_id !== $user->merchant_id, 404);

        return $variant;
    }

    public function render(): View
    {
        $variant = $this->variant();
        $range = $this->range();

        return view('livewire.merchant.stock-card', [
            'variant' => $variant,
            'card' => $range ? ItemCard::build($variant, ...$range) : null,
            'requests' => StockRequest::query()->where('product_variant_id', $variant->id)->latest('id')->limit(20)->get(),
        ]);
    }
}
