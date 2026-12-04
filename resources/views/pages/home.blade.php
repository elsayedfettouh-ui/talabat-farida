@extends('layouts.app')

@section('content')
    @inject('catalog', 'App\Catalog\Catalog')
    <main class="wrap" style="padding-block:32px">
        <div class="head"><div><h1 style="font-size:clamp(26px,3vw,36px)">{{ __('store.home_placeholder.title') }}</h1>
            <span class="muted">{{ __('store.home_placeholder.body') }}</span></div></div>
        <x-product-grid :products="array_slice($catalog->products(), 0, 4)" />
    </main>
@endsection
