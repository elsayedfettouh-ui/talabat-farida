<?php

namespace App\Livewire\Admin;

use App\Admin\ProductEditor;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Middleware\AdminCan;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Merchant products by tab (docs/08-admin.md, part 2.4), or, with $store,
 * the owner's own products (part 2.7, D-095).
 */
class ProductList extends Component
{
    use PanelTable;

    public const TABS = ['new', 'edits', 'approved', 'rejected', 'suspended'];

    #[Locked]
    public bool $store = false;

    #[Url]
    public string $tab = 'new';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $merchant = '';

    #[Url(except: '')]
    public string $category = '';

    /** On every request: the store's own products, or the merchants' (docs/08-admin.md, part 6.1, D-509). */
    public function booted(): void
    {
        AdminCan::check($this->store ? 'store' : 'review');
    }

    public function delete(int $id): void
    {
        $product = Product::query()->whereKey($id)->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->first();
        if ($this->store && $product) {
            ProductEditor::deleteStore($product);
            $this->dispatch('toast', message: __('admin.store.deleted'));
        }
    }

    public function render(): View
    {
        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'new';
        $base = Product::query()->whereHas('merchant', fn ($q) => $q->where('is_owner', $this->store));

        $filtered = (clone $base)
            ->when($this->category !== '', fn ($q) => $q->where('category_id', (int) $this->category))
            ->when(! $this->store && $this->merchant !== '', fn ($q) => $q->where('merchant_id', (int) $this->merchant))
            ->when(trim($this->q) !== '', function (Builder $query) {
                $term = '%'.trim($this->q).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $term)));
            });

        $counts = [];
        if (! $this->store) {
            foreach (self::TABS as $t) {
                $counts[$t] = $this->inTab(clone $filtered, $t)->count();
            }
        }

        $products = ($this->store ? $filtered : $this->inTab($filtered, $tab))
            ->with(['merchant', 'category' => fn ($q) => $q->withTrashed(), 'variants', 'images'])
            ->orderBy($tab === 'new' && ! $this->store ? 'created_at' : 'updated_at', $tab === 'new' && ! $this->store ? 'asc' : 'desc')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.admin.product-list', [
            'current' => $tab,
            'counts' => $counts,
            'products' => $products,
            'merchants' => $this->store ? collect() : Merchant::query()->where('is_owner', false)->orderBy('trade_name')->get(['id', 'trade_name']),
            'categories' => Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    private function inTab(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'new' => $query->where('status', ProductStatus::Pending),
            'edits' => $query->whereHas('revisions', fn ($q) => $q->where('status', ReviewStatus::Pending)),
            'approved' => $query->where('status', ProductStatus::Approved),
            'rejected' => $query->where('status', ProductStatus::Rejected),
            'suspended' => $query->where('status', ProductStatus::Suspended),
        };
    }
}
