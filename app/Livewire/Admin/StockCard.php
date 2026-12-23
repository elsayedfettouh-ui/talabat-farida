<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Http\Middleware\AdminCan;
use App\Livewire\Concerns\DateRange;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Stock\ItemCard;
use App\Stock\Stock;
use App\Stock\StockShort;
use App\Support\Digits;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Any variant's item card, with stock in and out written at once (docs/16-reports.md, parts 5.2 and 5.4).
 * Each movement is in the audit log too.
 */
class StockCard extends Component
{
    use DateRange;

    #[Locked]
    public int $variantId;

    public string $type = StockMovement::IN;

    public string $qty = '';

    public string $reason = '';

    /** On every request: the store's own item, or a merchant's (docs/08-admin.md, part 6.1, D-509). */
    public function booted(): void
    {
        self::allow($this->variant());
    }

    public static function allow(ProductVariant $variant): void
    {
        AdminCan::check($variant->product->merchant->is_owner ? 'store' : 'review');
    }

    public function mount(ProductVariant $variant): void
    {
        $this->variantId = $variant->id;
        $this->mountRange();
    }

    public function save(): void
    {
        $variant = $this->variant();
        abort_if($variant->trashed(), 404);
        $this->qty = trim(Digits::western($this->qty));
        $this->reason = trim($this->reason);
        $this->validate(self::rules(), [], self::names());

        try {
            DB::transaction(function () use ($variant) {
                $before = (int) ProductVariant::withTrashed()->whereKey($variant->id)->value('qty');
                $qty = (int) $this->qty;
                $line = Stock::move($variant->id, $this->type, $this->type === StockMovement::OUT ? -$qty : $qty, ['admin_id' => Auth::guard('admin')->id()], $this->reason);
                Audit::record('stock.'.$this->type, $variant->product, [$variant->sku => [$before, $line->balance]], $this->reason);
            });
        } catch (StockShort $e) {
            $this->addError('qty', $e->getMessage());

            return;
        }

        [$this->qty, $this->reason] = ['', ''];
        $this->dispatch('toast', message: __('stock.add.saved'));
    }

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'type' => ['required', Rule::in([StockMovement::IN, StockMovement::OUT])],
            'qty' => ['required', 'regex:/^\d{1,7}$/', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public static function names(): array
    {
        return ['type' => __('stock.add.type'), 'qty' => __('stock.add.qty'), 'reason' => __('stock.add.reason')];
    }

    private function variant(): ProductVariant
    {
        return ProductVariant::withTrashed()->with(['product.merchant', 'optionValue1', 'optionValue2'])->findOrFail($this->variantId);
    }

    public function render(): View
    {
        $variant = $this->variant();
        $range = $this->range();

        return view('livewire.admin.stock-card', [
            'variant' => $variant,
            'card' => $range ? ItemCard::build($variant, ...$range) : null,
        ]);
    }
}
