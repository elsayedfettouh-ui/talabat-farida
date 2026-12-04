@inject('catalog', 'App\Catalog\Catalog')
@inject('cart', 'App\Cart\Cart')
@php($current = request()->is('c/*') ? request()->segment(2) : (request()->is('products') ? 'all' : null))
<header>
    <div class="wrap bar">
        <div style="display:flex;align-items:center;gap:4px">
            <button class="menu-btn" id="menu" type="button" aria-expanded="false" aria-controls="cats" aria-label="{{ __('store.header.menu') }}">
                <svg class="ic" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <x-logo />
        </div>
        <form class="searchbox" role="search" action="{{ url('/search') }}" method="get">
            <input name="q" type="search" value="{{ request()->is('search') ? request('q') : '' }}" placeholder="{{ __('store.header.search_placeholder') }}" aria-label="{{ __('store.header.search_label') }}" maxlength="100">
            <button type="submit" aria-label="{{ __('store.header.search') }}">
                <svg class="ic" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
            </button>
        </form>
        <div class="acts" style="justify-self:end">
            <a class="act" href="{{ url('/account') }}" aria-label="{{ __('store.header.account') }}">
                <svg class="ic" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20.5c1.2-4 4.3-6 8-6s6.8 2 8 6"/></svg>
                <span class="lbl">{{ __('store.header.account') }}</span>
            </a>
            <a class="act" href="{{ url('/cart') }}" aria-label="{{ __('store.header.cart_count', ['count' => $cart->count()]) }}">
                <svg class="ic" aria-hidden="true"><path d="M3 4h2.5l2 11.5h10.5L20.5 7.5H6.2"/><circle cx="9" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg>
                <span class="lbl">{{ __('store.header.cart') }}</span>
                <span class="count num" id="count" aria-hidden="true">{{ $cart->count() }}</span>
            </a>
        </div>
    </div>
    <nav class="wrap cats" id="cats" aria-label="{{ __('store.header.categories') }}">
        <a href="{{ url('/products') }}" @if ($current === 'all') aria-current="page" @endif>{{ __('store.header.all') }}</a>
        @foreach ($catalog->categories() as $category)
            <a href="{{ url('/c/'.$category->slug) }}" @if ($current === $category->slug) aria-current="page" @endif>{{ $category->name }}</a>
        @endforeach
    </nav>
</header>
