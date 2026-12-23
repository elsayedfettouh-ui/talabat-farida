<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\MerchantOrderStatus;
use App\Enums\MerchantPermission;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Merchant\Decisions;
use App\Models\MerchantOrder;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\ProductVariant;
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
            'newOrders' => $user->allows(MerchantPermission::Orders)
                ? MerchantOrder::query()->shownToMerchant()->where('merchant_id', $user->merchant_id)->where('status', MerchantOrderStatus::Confirmed)->count()
                : null,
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

    public function orders(): View
    {
        return $this->screen('merchant.orders.title', 'merchant.order-list');
    }

    public function order(Request $request, string $number): View
    {
        $part = $this->part($request, $number);

        return $this->screen('merchant.orders.title', 'merchant.order-show', ['part' => $part], __('admin.orders.order_no').' '.$number);
    }

    /** Shipping details and the merchant's own lines, to stick on the parcel (part 10). */
    public function orderPrint(Request $request, string $number): View
    {
        $part = $this->part($request, $number)->load('items');

        return view('pages.order-print', ['order' => $part->order, 'only' => $part]);
    }

    public function reports(): View
    {
        return $this->screen('merchant.reports.title', 'merchant.sales-report');
    }

    public function payouts(): View
    {
        return $this->screen('merchant.payouts.title', 'merchant.payouts');
    }

    public function lowStock(): View
    {
        return $this->screen('stock.low.title', 'merchant.low-stock');
    }

    /** One of this store's variants, deleted ones too (docs/16-reports.md, part 5.4). */
    public function stock(Request $request, int $variant): View
    {
        $variant = ProductVariant::withTrashed()->with('product')->findOrFail($variant);
        abort_if($variant->product?->merchant_id !== $request->user('merchant')->merchant_id, 404);

        return $this->screen('stock.title', 'merchant.stock-card', ['variant' => $variant], $variant->sku);
    }

    /** This merchant's shipment in an order; 404 when they have none in it (part 10). */
    private function part(Request $request, string $number): MerchantOrder
    {
        return MerchantOrder::query()->shownToMerchant()
            ->where('merchant_id', $request->user('merchant')->merchant_id)
            ->whereHas('order', fn ($q) => $q->where('number', (int) $number))
            ->with('order')
            ->firstOrFail();
    }

    public function store(): View
    {
        return $this->screen('merchant.store.title', 'merchant.store-data');
    }

    public function storeChanges(): View
    {
        return $this->screen('merchant.changes.title', 'merchant.store-changes-form');
    }

    public function shipping(): View
    {
        return $this->screen('merchant.shipping.title', 'merchant.shipping');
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
