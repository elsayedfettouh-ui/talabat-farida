@extends('layouts.app')

@section('title', __('store.done.title'))
@section('noindex', true)

@section('content')
    <main class="wrap done" style="padding-block-start:32px">
        <div class="banner">
            <h1 tabindex="-1" autofocus>{{ __('store.done.title') }}</h1>
            <p>{{ __('store.done.number') }} <bdi class="num">{{ $order->number }}</bdi>. {{ __('store.done.keep') }}</p>
            <p>{{ __($order->email ? 'store.done.confirm' : 'store.done.confirm_guest') }}</p>
        </div>
        <div class="rev"><div><h3>{{ __('store.checkout.delivery') }}</h3>{{ $order->name }}<br>{{ $order->address() }}</div></div>
        @include('partials.order-payment')
        @include('partials.order-shipments', ['timeline' => false])
        <div class="sumbox" style="margin-top:20px">
            @include('partials.order-sums')
        </div>
        <div class="co-acts">
            <x-button :href="url('/products')">{{ __('store.done.continue') }}</x-button>
            <x-button :href="route('track', $order->number)" variant="line">{{ __('store.done.track') }}</x-button>
            @if ($mine)
                <x-button :href="route('account.order', $order->number)" variant="line">{{ __('store.done.view') }}</x-button>
            @endif
        </div>
    </main>
@endsection
