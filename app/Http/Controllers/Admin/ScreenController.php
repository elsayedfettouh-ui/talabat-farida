<?php

namespace App\Http\Controllers\Admin;

use App\Content\Content;
use App\Enums\DocumentType;
use App\Enums\MerchantOrderStatus;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Enums\SpecialRequestStatus;
use App\Http\Controllers\Controller;
use App\Imports\Sheet;
use App\Imports\Workbook;
use App\Livewire\Admin\Import;
use App\Livewire\Admin\StockCard;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductRevision;
use App\Models\ProductVariant;
use App\Models\SpecialRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The super admin panel screens (docs/08-admin.md, part 2). Each one is a Livewire
 * component inside the sidebar layout. Routes are behind the admin guard.
 */
class ScreenController extends Controller
{
    public function home(): View
    {
        return view('panel.admin.home', [
            'merchants' => Merchant::query()->where('is_owner', false)->where('status', MerchantStatus::Pending)->count(),
            'products' => Product::query()->where('status', ProductStatus::Pending)->whereHas('merchant', fn ($q) => $q->where('is_owner', false))->count(),
            'edits' => ProductRevision::query()->where('status', ReviewStatus::Pending)->whereHas('product')->count(),
            'changes' => MerchantChangeRequest::query()->where('status', ReviewStatus::Pending)->whereHas('merchant')->count(),
            // Orders the store has to confirm with the buyer (docs/15-pre-launch.md, part 20.3).
            'pending' => Order::query()->shownToMerchants()->whereHas('merchantOrders', fn ($q) => $q->where('status', MerchantOrderStatus::New))->count(),
            // Asked for from the Gulf and not answered yet (docs/15-pre-launch.md, part 58).
            'requests' => SpecialRequest::query()->where('status', SpecialRequestStatus::New)->count(),
        ]);
    }

    public function orders(): View
    {
        return $this->screen('admin.orders.title', 'admin.order-list');
    }

    public function order(Order $order): View
    {
        return $this->screen('admin.orders.title', 'admin.order-show', ['order' => $order], __('admin.orders.order_no').' '.$order->number);
    }

    /** The same print page the buyer has, without merchant names (docs/06-orders.md, part 9). */
    public function orderPrint(Order $order): View
    {
        return view('pages.order-print', ['order' => $order->load('merchantOrders.items')]);
    }

    public function reports(): View
    {
        return $this->screen('admin.reports.title', 'admin.sales-report');
    }

    public function payouts(): View
    {
        return $this->screen('admin.payouts.title', 'admin.payouts');
    }

    public function coupons(): View
    {
        return $this->screen('admin.coupons.title', 'admin.coupons');
    }

    public function payout(Merchant $merchant): View
    {
        abort_if($merchant->is_owner, 404);

        return $this->screen('admin.payouts.title', 'admin.payout-show', ['merchant' => $merchant], $merchant->trade_name);
    }

    public function merchants(): View
    {
        return $this->screen('admin.merchants.title', 'admin.merchant-list');
    }

    public function merchant(Merchant $merchant): View
    {
        abort_if($merchant->is_owner, 404);

        return $this->screen('admin.merchants.title', 'admin.merchant-show', ['merchant' => $merchant], $merchant->trade_name);
    }

    /** A merchant file from the private disk, opened in the browser (part 2.3). */
    public function document(Merchant $merchant, string $type): StreamedResponse
    {
        $document = $merchant->documents()->where('type', DocumentType::tryFrom($type))->firstOrFail();

        return Storage::disk('local')->response($document->path, $document->original_name, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    /** A new file in a data change request, opened like the sign-up files (docs/13-merchant.md, part 4). */
    public function changeDocument(Merchant $merchant, MerchantChangeRequest $change, string $type): StreamedResponse
    {
        abort_if($change->merchant_id !== $merchant->id, 404);
        $document = $change->document($type) ?? abort(404);

        return Storage::disk('local')->response($document['path'], $document['original_name'], [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function products(): View
    {
        return $this->screen('admin.products.title', 'admin.product-list');
    }

    public function product(Product $product): View
    {
        $this->merchantProduct($product);

        return $this->screen('admin.products.title', 'admin.product-review', ['product' => $product], $product->name);
    }

    public function revision(Product $product): View
    {
        $this->merchantProduct($product);

        return $this->screen('admin.revision.title', 'admin.revision-review', ['product' => $product], $product->name);
    }

    public function productEdit(Product $product): View|RedirectResponse
    {
        $this->merchantProduct($product);
        // A waiting edit from the merchant is decided first (D-101).
        if ($product->pendingRevision()->exists()) {
            return redirect()->route('admin.products.revision', $product)->with('toast', __('admin.product.blocked'));
        }

        return $this->screen('admin.product.edit_title', 'admin.product-form', ['product' => $product], $product->name);
    }

    public function storeProducts(): View
    {
        return $this->screen('admin.store.title', 'admin.product-list', ['store' => true]);
    }

    public function storeCreate(): View
    {
        return $this->screen('admin.product.create_title', 'admin.product-form');
    }

    public function storeEdit(Product $product): View
    {
        abort_unless($product->merchant->is_owner, 404);

        return $this->screen('admin.product.edit_title', 'admin.product-form', ['product' => $product], $product->name);
    }

    public function categories(): View
    {
        return $this->screen('admin.categories.title', 'admin.categories');
    }

    public function customers(): View
    {
        return $this->screen('admin.customers.title', 'admin.customer-list');
    }

    public function customer(Customer $customer): View
    {
        // The buyer's orders: by account, or as a guest with the same email (D-105, docs/14-egypt.md, part 2).
        $orders = Order::query()->ofCustomer($customer)->with('merchantOrders:id,order_id,status')->latest('id')->get();

        return view('panel.admin.customer', ['customer' => $customer->load('addresses'), 'orders' => $orders]);
    }

    public function logs(): View
    {
        return $this->screen('admin.logs.title', 'admin.log-list');
    }

    public function shipping(): View
    {
        return $this->screen('admin.shipping.title', 'admin.shipping');
    }

    public function settings(): View
    {
        return $this->screen('admin.settings.title', 'admin.settings');
    }

    public function content(): View
    {
        return $this->screen('admin.content.title', 'admin.content-list');
    }

    public function contentEdit(string $key): View
    {
        abort_unless(isset(Content::PAGES[$key]), 404);

        return $this->screen('admin.content.title', 'admin.content-edit', ['key' => $key], Content::title($key));
    }

    public function lowStock(): View
    {
        return $this->screen('stock.low.title', 'admin.low-stock');
    }

    public function stock(int $variant): View
    {
        $variant = ProductVariant::withTrashed()->with('product.merchant')->findOrFail($variant);
        StockCard::allow($variant);

        return $this->screen('stock.title', 'admin.stock-card', ['variant' => $variant], $variant->sku);
    }

    public function stockRequests(): View
    {
        return $this->screen('stock.requests.title', 'admin.stock-requests');
    }

    public function stockAlerts(): View
    {
        return $this->screen('alerts.admin.title', 'admin.stock-alerts');
    }

    public function returns(): View
    {
        return $this->screen('returns.admin.title', 'admin.return-requests');
    }

    public function requests(): View
    {
        return $this->screen('special.admin.title', 'admin.special-request-list');
    }

    public function request(SpecialRequest $request): View
    {
        return $this->screen('special.admin.title', 'admin.special-request-show', ['request' => $request], __('special.number').' '.$request->number);
    }

    /** The buyer's photo, from the private disk. */
    public function requestPhoto(SpecialRequest $request): StreamedResponse
    {
        abort_unless($request->photo && Storage::disk('local')->exists($request->photo), 404);

        return Storage::disk('local')->response($request->photo, null, ['Content-Type' => 'image/jpeg', 'X-Content-Type-Options' => 'nosniff'], 'inline');
    }

    public function ratings(): View
    {
        return $this->screen('ratings.admin.title', 'admin.ratings');
    }

    public function trash(): View
    {
        return $this->screen('trash.title', 'admin.trash');
    }

    public function import(): View
    {
        return $this->screen('import.title', 'admin.import');
    }

    /** A sheet with the current data (docs/15-pre-launch.md, part 11.6, D-271). */
    public function importSheet(string $type): StreamedResponse
    {
        abort_unless(in_array($type, Sheet::TYPES, true), 404);
        abort_unless(in_array($type, Import::types(), true), 403);

        return Workbook::download(Sheet::for($type));
    }

    /** The staff accounts of this panel (docs/08-admin.md, part 6.1, D-509). */
    public function staff(): View
    {
        return $this->screen('admin.staff.title', 'admin.staff-list');
    }

    public function staffCreate(): View
    {
        return $this->screen('admin.staff.new', 'admin.staff-form');
    }

    public function staffEdit(Admin $staff): View
    {
        abort_if($staff->is_primary, 404);

        return $this->screen('admin.staff.title', 'admin.staff-form', ['staff' => $staff], $staff->name);
    }

    private function merchantProduct(Product $product): void
    {
        abort_if($product->merchant->is_owner, 404);
    }

    private function screen(string $title, string $component, array $params = [], ?string $name = null): View
    {
        return view('panel.admin.screen', [
            'title' => $name ? $name.' | '.__($title) : __($title),
            'component' => $component,
            'params' => $params,
        ]);
    }
}
