@extends('layouts.app')

@section('title', __('store.done.title'))
@section('noindex', true)

@section('content')
    <main class="wrap done" style="padding-block-start:32px">
        <div class="banner">
            <h1 tabindex="-1" autofocus>{{ __('store.done.title') }}</h1>
            <p>{{ __('store.done.number') }} <bdi class="num">{{ $order->no }}</bdi>. {{ __('store.done.keep') }}</p>
            @if (app()->isLocal())
                <p>{{ __('store.done.preview') }}</p>
            @endif
        </div>
        <div class="rev"><div><h3>{{ __('store.checkout.delivery') }}</h3>{{ $order->customer['name'] }}<br>{{ $order->address() }}</div></div>
        <div class="rev"><div><h3>{{ __('store.checkout.payment') }}</h3>{{ __('store.pay.'.$order->pay.'.name') }}</div></div>
        @foreach ($order->lines as $line)
            <x-mini-line :name="$line['name']" :art="$line['art']" :qty="$line['qty']" :total="\App\Orders\Order::lineTotal($line)" />
        @endforeach
        <div class="sumbox" style="margin-top:20px">
            <dl style="margin:0"><dt>{{ __('store.cart.total') }}</dt><dd><x-price :amount="$order->total()" /></dd></dl>
        </div>
        <div class="co-acts">
            <x-button :href="url('/products')">{{ __('store.done.continue') }}</x-button>
            <x-button :href="url('/track/'.$order->no)" variant="line">{{ __('store.done.track') }}</x-button>
            @if (app(\App\Account\Customer::class)->owns($order->customer['phone']))
                <x-button :href="route('account.order', $order->no)" variant="line">{{ __('store.done.view') }}</x-button>
            @endif
        </div>
    </main>
@endsection
