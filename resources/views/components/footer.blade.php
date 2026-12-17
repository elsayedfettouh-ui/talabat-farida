@inject('catalog', 'App\Catalog\Catalog')
<footer>
    <div class="wrap foot">
        <div>
            <x-logo footer />
            <p>{{ \App\Content\Content::field('footer', 'about') }}</p>
            {{-- The store's accounts from /admin/settings; empty ones do not show (docs/15-pre-launch.md, part 16.7). --}}
            @php($socials = \App\Support\SocialLinks::footer())
            @if ($socials)
                @php($icons = [
                    'whatsapp' => '<path d="M3.5 20.5l1.3-4.2A8.6 8.6 0 1 1 8 19.3z"/><path d="M9 8.6c0 3.3 2.9 6.2 6.2 6.4l1.1-1.6-1.9-.9-.8.8a4.4 4.4 0 0 1-2.4-2.4l.8-.8-.9-1.9z"/>',
                    'facebook' => '<path d="M14 21v-7.5h2.6l.4-3H14V8.7c0-.9.3-1.5 1.6-1.5H17V4.5a19 19 0 0 0-2.3-.1c-2.3 0-3.8 1.4-3.8 3.9v2.2H8.4v3H11V21"/>',
                    'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>',
                    'tiktok' => '<path d="M14 3.5v11.3a3.7 3.7 0 1 1-3.7-3.7"/><path d="M14 3.5a4.8 4.8 0 0 0 4.8 4.8"/>',
                ])
                <ul class="socials" aria-label="{{ __('store.footer.follow') }}">
                    @foreach ($socials as $link)
                        <li><a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ __('store.footer.social.'.$link['name']) }}" title="{{ __('store.footer.social.'.$link['name']) }}"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$link['name']] !!}</svg></a></li>
                    @endforeach
                </ul>
            @endif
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
                @if (\App\Support\Tracking::enabled())
                    {{-- Opens the consent bar again (docs/15-pre-launch.md, part 22.3). --}}
                    <li><button class="foot-btn" type="button" data-consent-open aria-controls="consent">{{ __('store.consent.settings') }}</button></li>
                @endif
            </ul>
        </nav>
    </div>
</footer>
