@extends('layouts.app')

@section('title', __('store.account.title'))
@section('noindex', true)

@section('content')
    <main class="wrap acc" style="padding-block-start:32px">
        <div class="acc-head">
            <div>
                <h1 tabindex="-1">{{ __('store.account.title') }}</h1>
                <p>{{ __('store.account.email') }} <bdi>{{ $email }}</bdi></p>
                <p><a class="link" href="{{ route('account.wishlist') }}">{{ __('store.wishlist.title') }}</a> <span class="muted num">({{ app(\App\Account\Wishlist::class)->count() }})</span></p>
            </div>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="btn" type="submit" data-confirm="{{ __('confirm.logout') }}" data-confirm-yes="{{ __('confirm.logout_yes') }}">{{ __('store.account.logout') }}</button>
            </form>
        </div>

        <section id="orders">
            <div class="head">
                <h2>{{ __('store.account.orders') }}</h2>
                <span class="muted">{{ __('store.account.count', ['count' => $orders->count()]) }}</span>
            </div>
            @if ($orders->isNotEmpty())
                <div class="olist">
                    @foreach ($orders as $order)
                        <a class="orow" href="{{ route('account.order', $order->number) }}">
                            <span><strong>{{ __('store.account.order_no') }} <bdi class="num">{{ $order->number }}</bdi></strong><span class="small muted num">{{ $order->created_at->display()->format('Y/m/d') }}</span></span>
                            <x-status-badge :status="$order->status()->value" />
                            <x-amount :stored="$order->liveTotal()" />
                            <span class="link">{{ __('store.account.details') }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <x-empty>
                    <p>{{ __('store.account.no_orders') }}</p>
                    <x-button :href="url('/products')">{{ __('store.cart.browse') }}</x-button>
                </x-empty>
            @endif
        </section>
    </main>
@endsection
