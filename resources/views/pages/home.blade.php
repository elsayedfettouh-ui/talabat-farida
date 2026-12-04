@extends('layouts.app')

@section('description', __('store.home.description'))

@section('content')
    <main>
        <div class="wrap hero">
            <section class="hero-main">
                <div class="hero-copy">
                    <h1>{{ __('store.home.hero_title') }}</h1>
                    <p>{{ __('store.home.hero_text') }}</p>
                    <div class="inline"><x-button :href="url('/products')" variant="sun">{{ __('store.home.shop_now') }}</x-button></div>
                </div>
                <div class="hero-art"><x-art :name="$home['hero_art']" on-gold /></div>
            </section>
            <div class="hero-side">
                @foreach ($home['promos'] as [$slug, $title, $art, $style])
                    <a class="promo {{ $style }}" href="{{ url('/c/'.$slug) }}">
                        <x-art :name="$art" :on-gold="$style === 'a'" />
                        <h2>{{ $title }}</h2>
                        <span>{{ __('store.home.see_collection') }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <section class="block wrap">
            <div class="head"><h2>{{ __('store.home.by_category') }}</h2></div>
            <div class="tiles">
                @foreach ($categories as $category)
                    <a class="tile" href="{{ url('/c/'.$category->slug) }}"><x-art :name="$category->art" />{{ $category->name }}</a>
                @endforeach
            </div>
        </section>

        <section class="block wrap">
            <div class="head"><h2>{{ __('store.home.new') }}</h2><a class="link" href="{{ url('/products') }}">{{ __('store.home.all_products') }}</a></div>
            <x-product-grid :products="$newest" />
        </section>

        @if ($featured)
            <section class="block wrap">
                <div class="feature">
                    <div class="txt">
                        <h2>{{ $home['featured']['title'] }}</h2>
                        <p>{{ $home['featured']['text'] }}</p>
                        <x-button :href="url('/products/'.$featured->sku)" variant="sun">{{ __('store.home.see_details') }}</x-button>
                    </div>
                    <div class="side"><x-art :name="$featured->art" on-gold /></div>
                </div>
            </section>
        @endif

        @if ($essentialsCategory)
            <section class="block wrap">
                <div class="head"><h2>{{ __('store.home.essentials') }}</h2><a class="link" href="{{ url('/c/'.$essentialsCategory->slug) }}">{{ __('store.home.see_all') }}</a></div>
                <x-product-grid :products="$essentials" />
            </section>
        @endif

        @php
            $icons = [
                '<path d="M2 6h12v10H2zM14 9h4l4 4v3h-8z"/><circle cx="6.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>',
                '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
                '<path d="M4 10h11a5 5 0 0 1 0 10H8"/><path d="m8 6-4 4 4 4"/>',
                '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/>',
            ];
        @endphp
        <ul class="wrap serv">
            @foreach (__('store.home.services') as $i => [$title, $text])
                <li>
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$i] !!}</svg>
                    <span><strong>{{ $title }}</strong><span class="small muted">{{ $text }}</span></span>
                </li>
            @endforeach
        </ul>
    </main>
@endsection
