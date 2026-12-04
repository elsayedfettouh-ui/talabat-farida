@extends('layouts.app')

@section('title', $product->name)
@section('description', mb_substr($product->description, 0, 155))

@section('content')
    @php($categoryUrl = $category ? url('/c/'.$category->slug) : null)
    <main class="wrap">
        <x-breadcrumb :items="array_values(array_filter([$category ? [$category->name, $categoryUrl] : null, [$product->name, null]]))" />

        <div @class(['pd', 'off' => ! $product->inStock()])>
            <div class="pic"><x-art :name="$product->art" /></div>
            <div>
                <h1>{{ $product->name }}</h1>
                <p><x-price :amount="$product->price" /></p>
                <p @class(['stock', 'no' => ! $product->inStock()])>{{ $product->inStock() ? __('store.product.in_stock') : __('store.product.out_of_stock') }}</p>
                <p class="desc">{{ $product->description }}</p>

                @if ($product->inStock())
                    <livewire:add-to-cart :sku="$product->sku" stepper />
                @else
                    <div class="buyrow"><button class="btn hot" type="button" disabled>{{ __('store.card.out') }}</button></div>
                @endif

                <dl class="spec">
                    <div><dt>{{ __('store.product.sku') }}</dt><dd><bdi>{{ $product->sku }}</bdi></dd></div>
                    @if ($category)
                        <div><dt>{{ __('store.product.category') }}</dt><dd><a class="link" href="{{ $categoryUrl }}">{{ $category->name }}</a></dd></div>
                    @endif
                </dl>
            </div>
        </div>

        @if ($related)
            <section class="block">
                <div class="head"><h2>{{ __('store.product.others') }}</h2></div>
                <x-product-grid :products="$related" />
            </section>
        @endif
    </main>
@endsection
