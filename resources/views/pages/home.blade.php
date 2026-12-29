@extends('layouts.app')

@section('description', \App\Content\Content::field('home', 'description'))
@push('head')
    <x-share-tags :title="__('store.name').' | '.__('store.tagline')" :description="\App\Content\Content::field('home', 'description')" />
@endpush

@section('content')
    {{-- The hero products and the first photo of each category are picked here, not in the controller (Q-182, D-309). --}}
    @php
        $catalog = app(\App\Catalog\Catalog::class);
        $heroes = \App\Support\HomePicks::products('hero', $catalog, $home['hero']);
        $turns = count($heroes) > 1;
        $text = \App\Content\Content::get('home')['fields'];
        $categoryPhotos = collect($catalog->products())->filter(fn ($p) => $p->images)->groupBy('category')->map(fn ($group) => $group->first()->thumbs()[0])->all();
    @endphp
    <main>
        {{-- A light text panel with the price tag beside a large product photo, then the categories as photo tiles (D-302). --}}
        {{-- Up to five products take turns every few seconds: the title stays, the photo and the price tag change (docs/15-pre-launch.md, part 37, D-485 to D-489). --}}
        <section class="wrap ch" @if ($turns) data-hero data-seconds="{{ \App\Support\HomePicks::SECONDS }}" @endif>
            <div class="ch-txt">
                <h1>{{ $text['hero_title'] }}</h1>
                <p>{{ $text['hero_text'] }}</p>
                @if ($heroes)
                    <div class="ch-tags" @if ($turns) aria-live="off" @endif>
                        @foreach ($heroes as $i => $hero)
                            <a @class(['tag', 'is-on' => $i === 0]) href="{{ $hero->url() }}" @if ($i > 0) inert @endif><x-price :amount="$hero->price" /> <small>{{ $hero->name }}</small></a>
                        @endforeach
                    </div>
                @endif
                <x-button :href="url('/products')">{{ __('store.home.shop_now') }}</x-button>
            </div>
            @if ($heroes)
                <div class="ch-ph">
                    @foreach ($heroes as $i => $hero)
                        <a @class(['ch-slide', 'is-on' => $i === 0]) href="{{ $hero->url() }}" tabindex="-1" aria-hidden="true">
                            @if ($hero->images)
                                <img src="{{ $hero->images[0] }}" alt="" @if ($i === 0) fetchpriority="high" @else fetchpriority="low" loading="lazy" @endif>
                            @else
                                <x-art :name="$hero->art" />
                            @endif
                        </a>
                    @endforeach
                    @if ($turns)
                        <div class="ch-ctl" role="group" aria-label="{{ __('store.home.hero_controls') }}">
                            @foreach ($heroes as $i => $hero)
                                <button class="ch-dot" type="button" data-go="{{ $i }}" aria-current="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ __('store.home.hero_go', ['n' => $i + 1, 'm' => count($heroes), 'name' => $hero->name]) }}"></button>
                            @endforeach
                            <button class="ch-toggle" type="button" data-hero-toggle data-pause="{{ __('store.home.hero_pause') }}" data-play="{{ __('store.home.hero_play') }}" aria-label="{{ __('store.home.hero_pause') }}">
                                <svg class="i-pause" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14M16 5v14"/></svg>
                                <svg class="i-play" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5l11 7-11 7z"/></svg>
                            </button>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        <nav class="wrap ccats" aria-label="{{ __('store.home.by_category') }}">
            @foreach ($categories as $category)
                <a class="ccat" href="{{ url('/c/'.$category->slug) }}">
                    @if ($categoryPhotos[$category->slug] ?? null)
                        <img src="{{ $categoryPhotos[$category->slug] }}" alt="" loading="lazy">
                    @else
                        <x-art :name="$category->art" />
                    @endif
                    {{ $category->name }}
                </a>
            @endforeach
        </nav>

        <section class="block wrap">
            <div class="head"><h2>{{ $text['new'] }}</h2><a class="link" href="{{ url('/products') }}">{{ __('store.home.all_products') }}</a></div>
            <x-product-grid :products="$newest" />
        </section>

        @if ($featured)
            <section class="block wrap">
                <div class="feature">
                    <div class="txt">
                        <h2>{{ $text['featured_title'] }}</h2>
                        <p>{{ $text['featured_text'] }}</p>
                        <x-button :href="$featured->url()">{{ __('store.home.see_details') }}</x-button>
                    </div>
                    <div class="side">@if ($featured->images)<img src="{{ $featured->images[0] }}" alt="" loading="lazy">@else<x-art :name="$featured->art" />@endif</div>
                </div>
            </section>
        @endif

        {{-- "Order from the Gulf" (docs/15-pre-launch.md, part 58). One column: there is no picture beside it. --}}
        <section class="block wrap">
            <div class="feature" style="grid-template-columns:1fr">
                <div class="txt">
                    <h2>{{ __('special.home_title') }}</h2>
                    <p>{{ __('special.home_text', ['days' => \App\Support\Language::days(\App\Orders\SpecialRequests::days())]) }}</p>
                    <x-button :href="route('request')">{{ __('special.title') }}</x-button>
                </div>
            </div>
        </section>

        @if ($essentialsCategory && $essentials)
            <section class="block wrap">
                <div class="head"><h2>{{ $text['essentials'] }}</h2><a class="link" href="{{ url('/c/'.$essentialsCategory->slug) }}">{{ __('store.home.see_all') }}</a></div>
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
            @foreach (\App\Content\Content::services() as $i => [$title, $line])
                <li>
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$i] !!}</svg>
                    <span><strong>{{ $title }}</strong><span class="small muted">{{ $line }}</span></span>
                </li>
            @endforeach
        </ul>
    </main>
@endsection
