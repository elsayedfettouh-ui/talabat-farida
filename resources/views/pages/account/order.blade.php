@extends('layouts.app')

@section('title', __('store.account.order_no').' '.$order->no)
@section('noindex', true)

@section('content')
    <main class="wrap acc">
        <nav class="crumb" aria-label="{{ __('store.crumb.label') }}">
            <a href="{{ route('account') }}">{{ __('store.account.title') }}</a> / <span aria-current="page">{{ __('store.account.order_no') }} <bdi class="num">{{ $order->no }}</bdi></span>
        </nav>
        <div class="head">
            <div>
                <h1 tabindex="-1" style="font-size:clamp(26px,3vw,34px)">{{ __('store.account.order_no') }} <bdi class="num">{{ $order->no }}</bdi></h1>
                <span class="muted">{{ $order->dateText() }}</span>
            </div>
            <x-status-badge :status="$order->status" />
        </div>
        <div class="odetail">
            <div>
                @foreach ($order->lines as $line)
                    <x-mini-line :name="$line['name']" :art="$line['art']" :qty="$line['qty']" :total="\App\Orders\Order::lineTotal($line)" />
                @endforeach
                <div class="rev" style="margin-top:20px"><div><h3>{{ __('store.checkout.delivery') }}</h3>{{ $order->customer['name'] }}<br>{{ $order->address() }}</div></div>
                <div class="rev"><div><h3>{{ __('store.checkout.payment') }}</h3>{{ __('store.pay.'.$order->pay.'.name') }}</div></div>
            </div>
            <aside class="sumbox">
                <h2 style="font-size:20px">{{ __('store.account.amount') }}</h2>
                <dl>
                    <dt>{{ __('store.cart.total') }}</dt><dd><x-price :amount="$order->total()" /></dd>
                    <dt>{{ __('store.cart.shipping') }}</dt><dd>{{ __('store.cart.shipping_later') }}</dd>
                </dl>
                <x-button :href="url('/track/'.$order->no)">{{ __('store.done.track') }}</x-button>
            </aside>
        </div>
    </main>
@endsection
