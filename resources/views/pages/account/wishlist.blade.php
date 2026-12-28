@extends('layouts.app')

@section('title', __('store.wishlist.title'))
@section('noindex', true)

@section('content')
    <main class="wrap acc" style="padding-block-start:32px">
        <nav class="crumb" aria-label="{{ __('store.crumb.label') }}">
            <a href="{{ route('account') }}">{{ __('store.account.title') }}</a> / <span aria-current="page">{{ __('store.wishlist.title') }}</span>
        </nav>
        <div class="head">
            <h1 tabindex="-1">{{ __('store.wishlist.title') }}</h1>
            <span class="muted">{{ trans_choice('store.wishlist.count', $items->count(), ['count' => $items->count()]) }}</span>
        </div>
        @if ($items->isNotEmpty())
            <div class="grid">
                @foreach ($items as $row)
                    @if ($row['product'])
                        <x-product-card :product="$row['product']" />
                    @else
                        {{-- No longer in the store: its name, "unavailable" and a way to remove it (D-466). --}}
                        <article class="wishgone">
                            <h3>{{ $row['item']->product?->shownName() }}</h3>
                            <span class="flag" style="position:static;justify-self:start">{{ __('store.wishlist.unavailable') }}</span>
                            <form method="post" action="{{ route('wishlist.toggle', $row['item']->product_id) }}">
                                @csrf
                                <button class="btn line" type="submit">{{ __('store.wishlist.remove') }}</button>
                            </form>
                        </article>
                    @endif
                @endforeach
            </div>
        @else
            <x-empty>
                <p>{{ __('store.wishlist.empty') }}</p>
                <x-button :href="url('/products')">{{ __('store.cart.browse') }}</x-button>
            </x-empty>
        @endif
    </main>
@endsection
