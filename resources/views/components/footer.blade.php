@inject('catalog', 'App\Catalog\Catalog')
<footer>
    <div class="wrap foot">
        <div>
            <x-logo footer />
            <p>{{ \App\Content\Content::field('footer', 'about') }}</p>
        </div>
        <nav aria-label="{{ __('store.footer.shop') }}">
            <h3>{{ __('store.footer.shop') }}</h3>
            <ul>
                @foreach ($catalog->categories() as $category)
                    <li><a href="{{ url('/c/'.$category->slug) }}">{{ $category->name }}</a></li>
                @endforeach
            </ul>
        </nav>
        <nav aria-label="{{ __('store.footer.orders') }}">
            <h3>{{ __('store.footer.orders') }}</h3>
            <ul>
                <li><a href="{{ url('/account') }}">{{ __('store.footer.account') }}</a></li>
                <li><a href="{{ url('/account#orders') }}">{{ __('store.footer.my_orders') }}</a></li>
                <li><a href="{{ url('/track') }}">{{ __('store.footer.track') }}</a></li>
                <li><a href="{{ url('/cart') }}">{{ __('store.footer.cart') }}</a></li>
            </ul>
        </nav>
        <nav aria-label="{{ __('store.footer.store') }}">
            <h3>{{ __('store.footer.store') }}</h3>
            <ul>
                <li><a href="{{ url('/about') }}">{{ __('store.footer.about_us') }}</a></li>
                <li><a href="{{ url('/contact') }}">{{ __('store.footer.contact') }}</a></li>
                <li><a href="{{ url('/returns') }}">{{ __('store.footer.returns') }}</a></li>
                <li><a href="{{ url('/shipping') }}">{{ __('store.footer.shipping') }}</a></li>
                <li><a href="{{ url('/privacy') }}">{{ __('store.footer.privacy') }}</a></li>
                <li><a href="{{ url('/terms') }}">{{ __('store.footer.terms') }}</a></li>
            </ul>
        </nav>
    </div>
</footer>
