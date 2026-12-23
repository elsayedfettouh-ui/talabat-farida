<?php

namespace App\Livewire\Admin;

use App\Admin\Audit;
use App\Livewire\Admin\Concerns\AdminScreen;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Merchant;
use App\Models\MerchantPayout;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The trash (docs/15-pre-launch.md, part 33, D-470, D-471): deleted products, categories, coupons and payouts.
 * Everything can come back. Only a coupon or a category with no products at all can go for good: their code
 * and link stay taken while they wait here. Products and payouts stay for old orders and statements.
 */
class Trash extends Component
{
    use AdminScreen;
    use WithPagination;

    public const NEEDS = 'primary';

    public const TABS = ['products', 'categories', 'coupons', 'payouts'];

    #[Url(except: 'products')]
    public string $tab = 'products';

    public ?string $error = null;

    public function updatedTab(): void
    {
        $this->tab = in_array($this->tab, self::TABS, true) ? $this->tab : 'products';
        $this->error = null;
        $this->resetPage();
    }

    public function restore(string $type, int $id): void
    {
        $this->error = null;
        $done = DB::transaction(fn () => match ($type) {
            'products' => $this->restoreProduct($id),
            'categories' => $this->restoreSimple(Category::class, $id, 'category.restore', fn (Category $c) => [__('admin.categories.name') => [null, $c->name]]),
            'coupons' => $this->restoreSimple(Coupon::class, $id, 'coupon.restore', fn (Coupon $c) => [__('admin.coupons.code') => [null, $c->code]]),
            'payouts' => $this->restorePayout($id),
            default => false,
        });
        if ($done) {
            $this->dispatch('toast', message: __('trash.restored'));
        }
    }

    /** For good: a coupon no order used, or a category no product points at, deleted or not. */
    public function purge(string $type, int $id): void
    {
        $this->error = null;
        $done = DB::transaction(function () use ($type, $id) {
            $model = match ($type) {
                'categories' => Category::onlyTrashed()->whereKey($id)->lockForUpdate()->first(),
                'coupons' => Coupon::onlyTrashed()->whereKey($id)->lockForUpdate()->first(),
                default => null,
            };
            if (! $model) {
                return $this->stale();
            }
            if ($model instanceof Category && Product::withTrashed()->where('category_id', $model->id)->exists()) {
                $this->error = __('trash.category_has_products', ['name' => $model->name]);

                return false;
            }
            if ($model instanceof Coupon && $model->orders()->exists()) {
                $this->error = __('trash.coupon_used', ['code' => $model->code]);

                return false;
            }
            $model instanceof Category
                ? Audit::record('category.purge', $model, [__('admin.categories.name') => [$model->name, null]])
                : Audit::record('coupon.purge', $model, [__('admin.coupons.code') => [$model->code, null]]);
            $model->forceDelete();

            return true;
        });
        if ($done) {
            $this->dispatch('toast', message: __('trash.purged'));
        }
    }

    private function restoreProduct(int $id): bool
    {
        $product = Product::onlyTrashed()->whereKey($id)->lockForUpdate()->first();
        if (! $product) {
            return $this->stale();
        }
        // It comes back only where it can show: its category and its merchant are still there.
        if (! Category::query()->whereKey($product->category_id)->exists()) {
            $this->error = __('trash.category_first', ['name' => $product->name]);

            return false;
        }
        $merchant = Merchant::withTrashed()->find($product->merchant_id);
        if (! $merchant || $merchant->trashed()) {
            $this->error = __('trash.merchant_gone', ['name' => $product->name]);

            return false;
        }
        $product->restore();
        Audit::record($merchant->is_owner ? 'store_product.restore' : 'product.restore', $product, [__('admin.product.name') => [null, $product->name]]);

        return true;
    }

    /**
     * @param  class-string<Category|Coupon>  $class
     * @param  callable(Category|Coupon): array<string, array{0: mixed, 1: mixed}>  $changes
     */
    private function restoreSimple(string $class, int $id, string $action, callable $changes): bool
    {
        $model = $class::onlyTrashed()->whereKey($id)->lockForUpdate()->first();
        if (! $model) {
            return $this->stale();
        }
        $model->restore();
        Audit::record($action, $model, $changes($model));

        return true;
    }

    private function restorePayout(int $id): bool
    {
        $payout = MerchantPayout::onlyTrashed()->whereKey($id)->lockForUpdate()->first();
        if (! $payout) {
            return $this->stale();
        }
        $payout->restore();
        $merchant = Merchant::withTrashed()->findOrFail($payout->merchant_id);
        Audit::record('payout.restored', $merchant, [
            __('admin.payouts.directions.'.$payout->direction) => [null, Money::fromStored($payout->amount).' — '.$payout->paid_on->format('Y-m-d')],
        ], $payout->reference);

        return true;
    }

    private function stale(): bool
    {
        $this->error = __('trash.stale');

        return false;
    }

    public function render(): View
    {
        $query = match ($this->tab) {
            'categories' => Category::onlyTrashed(),
            'coupons' => Coupon::onlyTrashed(),
            'payouts' => MerchantPayout::onlyTrashed()->with(['merchant' => fn ($q) => $q->withTrashed()->select('id', 'trade_name')]),
            default => Product::onlyTrashed()->with([
                'merchant' => fn ($q) => $q->withTrashed()->select('id', 'trade_name', 'is_owner', 'deleted_at'),
                'category' => fn ($q) => $q->withTrashed()->select('id', 'name', 'deleted_at'),
            ]),
        };

        return view('livewire.admin.trash', [
            'items' => $query->latest('deleted_at')->latest('id')->paginate(30),
            'counts' => [
                'products' => Product::onlyTrashed()->count(),
                'categories' => Category::onlyTrashed()->count(),
                'coupons' => Coupon::onlyTrashed()->count(),
                'payouts' => MerchantPayout::onlyTrashed()->count(),
            ],
            'productsByCategory' => $this->tab === 'categories'
                ? Product::withTrashed()->selectRaw('category_id, count(*) as n')->groupBy('category_id')->pluck('n', 'category_id')
                : collect(),
        ]);
    }
}
