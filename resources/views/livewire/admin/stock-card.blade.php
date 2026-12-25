<div>
    <x-panel-back class="noprint" :href="route($variant->product->merchant->is_owner ? 'admin.store.products.edit' : 'admin.products.show', $variant->product)" :to="$variant->product->name" />
    <h1 tabindex="-1">{{ __('stock.title') }}</h1>

    @include('partials.stock-card', ['forMerchant' => false, 'export' => route('admin.stock.export', ['variant' => $variant->id, 'from' => $from, 'to' => $to])])

    @unless ($variant->trashed())
        @include('partials.stock-form', ['action' => 'save', 'title' => __('stock.add.title'), 'button' => __('stock.add.save'), 'note' => null])
    @endunless
</div>
