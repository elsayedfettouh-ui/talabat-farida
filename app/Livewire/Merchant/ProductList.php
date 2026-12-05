<?php

namespace App\Livewire\Merchant;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Livewire\Admin\Concerns\PanelTable;
use App\Livewire\Merchant\Concerns\MerchantScreen;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The merchant's own products by tab, with the commission to read only (docs/13-merchant.md, part 3.2, D-113). */
class ProductList extends Component
{
    use MerchantScreen;
    use PanelTable;

    public const TABS = ['approved', 'pending', 'rejected', 'suspended', 'edits'];

    #[Url]
    public string $tab = 'approved';

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $category = '';

    public function render(): View
    {
        $user = $this->user('products');
        $tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'approved';

        $filtered = Product::query()->where('merchant_id', $user->merchant_id)
            ->when($this->category !== '', fn ($q) => $q->where('category_id', (int) $this->category))
            ->when(trim($this->q) !== '', function (Builder $query) {
                $term = '%'.trim($this->q).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $term)));
            });

        $counts = [];
        foreach (self::TABS as $t) {
            $counts[$t] = $this->inTab($filtered->clone(), $t)->count();
        }

        $products = $this->inTab($filtered, $tab)
            ->with(['category' => fn ($q) => $q->withTrashed(), 'variants', 'images', 'pendingRevision:id,product_id,status'])
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        return view('livewire.merchant.product-list', [
            'current' => $tab,
            'counts' => $counts,
            'products' => $products,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    private function inTab($query, string $tab)
    {
        return match ($tab) {
            'edits' => $query->whereHas('revisions', fn ($q) => $q->where('status', ReviewStatus::Pending)),
            default => $query->where('status', ProductStatus::from($tab)),
        };
    }
}
