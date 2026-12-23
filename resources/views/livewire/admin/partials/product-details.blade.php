{{-- A product's fields, images and variants, read only ($product). $stockRoute: the item card route of this panel, or null. --}}
@php($stockRoute ??= null)
<section class="pbox">
    <dl class="pdl">
        <div><dt>{{ __('admin.product.name') }}</dt><dd>{{ $product->name }}</dd></div>
        <div><dt>{{ __('admin.product.category') }}</dt><dd>{{ $product->category?->name }}</dd></div>
        <div><dt>{{ __('admin.product.weight') }}</dt><dd class="num">{{ $product->weight ?? '—' }}</dd></div>
        <div><dt>{{ __('admin.product.size') }}</dt><dd class="num"><bdi dir="ltr">{{ \App\Admin\ProductData::sizeText($product->only(['length', 'width', 'height'])) ?? '—' }}</bdi></dd></div>
        @if ($grams = \App\Orders\ShippingRates::grams($product))
            <div><dt>{{ __('admin.product.ship_weight') }}</dt><dd class="num">{{ rtrim(rtrim(\App\Support\Amount::stored($grams), '0'), '.') }}</dd></div>
        @endif
        <div class="full"><dt>{{ __('admin.product.description') }}</dt><dd class="pre">{{ $product->description }}</dd></div>
    </dl>
</section>

<section class="pbox">
    <h2>{{ __('admin.product.images') }}</h2>
    <ul class="pimages">
        @foreach ($product->images as $image)
            <li><x-thumb :path="$image->path" :art="$product->category?->art ?? 'basket'" :alt="$product->name" /></li>
        @endforeach
    </ul>
</section>

<section class="pbox">
    <h2>{{ __('admin.product.variants') }}</h2>
    @if ($product->options->isNotEmpty())
        <p class="muted">{{ $product->options->map(fn ($o) => $o->name.': '.$o->values->pluck('value')->implode('، '))->implode(' | ') }}</p>
    @endif
    <div class="ptable">
        <table>
            <thead>
                <tr>
                    @if ($product->has_variants)<th>{{ __('admin.product.variant') }}</th>@endif
                    <th>{{ __('admin.product.sku') }}</th>
                    <th>{{ __('admin.product.price') }}</th>
                    <th>{{ __('admin.product.compare_at') }}</th>
                    <th>{{ __('admin.product.qty') }}</th>
                    @if ($stockRoute)<th><span class="sr">{{ __('stock.card') }}</span></th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach ($product->variants as $v)
                    <tr>
                        @if ($product->has_variants)<td>{{ $v->label() }}</td>@endif
                        <td class="nowrap"><bdi>{{ $v->sku }}</bdi></td>
                        <td><x-price :amount="\App\Support\Money::fromStored($v->price)" /></td>
                        <td>@if ($v->compare_at_price)<x-price :amount="\App\Support\Money::fromStored($v->compare_at_price)" />@else — @endif</td>
                        <td class="num">{{ $v->qty }}</td>
                        @if ($stockRoute)<td><a class="link" href="{{ route($stockRoute, $v) }}">{{ __('stock.card') }}</a></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
