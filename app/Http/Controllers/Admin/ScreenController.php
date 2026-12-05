<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DocumentType;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Models\Product;
use App\Models\ProductRevision;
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
        ]);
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
        return view('panel.admin.customer', ['customer' => $customer->load('addresses')]);
    }

    public function logs(): View
    {
        return $this->screen('admin.logs.title', 'admin.log-list');
    }

    public function settings(): View
    {
        return $this->screen('admin.settings.title', 'admin.settings');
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
