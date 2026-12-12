<div>
    <p class="crumbs noprint">
        @if ($variant->product->merchant->is_owner)
            <a class="link" href="{{ route('admin.store.products.edit', $variant->product) }}">{{ $variant->product->name }}</a>
        @else
            <a class="link" href="{{ route('admin.products.show', $variant->product) }}">{{ $variant->product->name }}</a>
        @endif
    </p>
    <h1 tabindex="-1">{{ __('stock.title') }}</h1>

    @include('partials.stock-card', ['forMerchant' => false, 'export' => route('admin.stock.export', ['variant' => $variant->id, 'from' => $from, 'to' => $to])])

    @unless ($variant->trashed())
        @include('partials.stock-form', ['action' => 'save', 'title' => __('stock.add.title'), 'button' => __('stock.add.save'), 'note' => null])
    @endunless
</div>
