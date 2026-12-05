<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Merchant\Decisions;
use App\Models\MerchantUser;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The merchant panel screens (docs/13-merchant.md, part 3). Each one is a Livewire
 * component inside the sidebar layout. Routes check the guard, the store status and
 * the permission; a product or staff account of another merchant answers 404.
 */
class ScreenController extends Controller
{
    public function home(Request $request): View
    {
        $user = $request->user('merchant');
        $products = $user->merchant->products();

        return view('panel.merchant.home', [
            'user' => $user,
            'counts' => (clone $products)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'edits' => (clone $products)->whereHas('pendingRevision')->count(),
            'decisions' => Decisions::latest($user),
        ]);
    }

    public function products(): View
    {
        return $this->screen('merchant.products.title', 'merchant.product-list');
    }

    public function productCreate(): View
    {
        return $this->screen('admin.product.create_title', 'admin.product-form', ['forMerchant' => true]);
    }

    public function product(Request $request, Product $product): View
    {
        $this->own($request, $product);

        return $this->screen('merchant.products.title', 'merchant.product-show', ['product' => $product], $product->name);
    }

    public function productEdit(Request $request, Product $product): View|RedirectResponse
    {
        $this->own($request, $product);
        // A suspended product is not edited (D-114).
        if ($product->status === ProductStatus::Suspended) {
            return redirect()->route('merchant.products.show', $product)->with('toast', __('merchant.products.suspended_note'));
        }

        return $this->screen('admin.product.edit_title', 'admin.product-form', ['product' => $product, 'forMerchant' => true], $product->name);
    }

    public function store(): View
    {
        return $this->screen('merchant.store.title', 'merchant.store-data');
    }

    public function storeChanges(): View
    {
        return $this->screen('merchant.changes.title', 'merchant.store-changes-form');
    }

    public function staff(): View
    {
        return $this->screen('merchant.staff.title', 'merchant.staff-list');
    }

    public function staffCreate(): View
    {
        return $this->screen('merchant.staff.new', 'merchant.staff-form');
    }

    public function staffEdit(Request $request, MerchantUser $staff): View
    {
        abort_if($staff->merchant_id !== $request->user('merchant')->merchant_id || $staff->is_primary, 404);

        return $this->screen('merchant.staff.edit', 'merchant.staff-form', ['staff' => $staff], $staff->name);
    }

    public function account(): View
    {
        return $this->screen('merchant.account.title', 'merchant.account');
    }

    private function own(Request $request, Product $product): void
    {
        abort_if($product->merchant_id !== $request->user('merchant')->merchant_id, 404);
    }

    private function screen(string $title, string $component, array $params = [], ?string $name = null): View
    {
        return view('panel.merchant.screen', [
            'title' => $name ? $name.' | '.__($title) : __($title),
            'component' => $component,
            'params' => $params,
        ]);
    }
}
