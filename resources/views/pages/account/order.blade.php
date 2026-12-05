@extends('layouts.app')

@section('title', __('store.account.order_no').' '.$order->number)
@section('noindex', true)

@section('content')
    <main class="wrap acc">
        <nav class="crumb" aria-label="{{ __('store.crumb.label') }}">
            <a href="{{ route('account') }}">{{ __('store.account.title') }}</a> / <span aria-current="page">{{ __('store.account.order_no') }} <bdi class="num">{{ $order->number }}</bdi></span>
        </nav>
        <div class="head">
            <div>
                <h1 tabindex="-1" style="font-size:clamp(26px,3vw,34px)">{{ __('store.account.order_no') }} <bdi class="num">{{ $order->number }}</bdi></h1>
                <span class="muted num">{{ $order->created_at->display()->format('Y/m/d') }}</span>
            </div>
            <x-status-badge :status="$order->status()->value" />
        </div>
        <div class="odetail">
            <div>
                @include('partials.order-shipments', ['timeline' => true])
                <div class="rev" style="margin-top:20px"><div><h3>{{ __('store.checkout.delivery') }}</h3>{{ $order->name }}<br><bdi>{{ $order->phone }}</bdi><br>{{ $order->address() }}@if ($order->note)<br>{{ $order->note }}@endif</div></div>
                <div class="rev"><div><h3>{{ __('store.checkout.payment') }}</h3>{{ $order->payment_method->label() }}</div></div>
            </div>
            <aside class="sumbox">
                <h2 style="font-size:20px">{{ __('store.account.amount') }}</h2>
                @include('partials.order-sums')
                <x-button :href="route('order.print', $order->number)" variant="line">{{ __('store.orders.print') }}</x-button>
                <livewire:cancel-order :number="$order->number" />
            </aside>
        </div>
    </main>
@endsection
