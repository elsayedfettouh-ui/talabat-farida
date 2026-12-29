@extends('layouts.app')

@section('title', __('store.track.title').' '.$order->number)
@section('noindex', true)

@section('content')
    <main class="wrap" style="padding-block-start:32px">
        <div class="trk">
            <div class="head">
                <div>
                    <h1 tabindex="-1" style="font-size:clamp(24px,3vw,32px)">{{ __('store.account.order_no') }} <bdi class="num">{{ $order->number }}</bdi></h1>
                    <span class="muted">{{ __('store.track.date') }} <bdi class="num">{{ $order->created_at->display()->format('Y/m/d') }}</bdi></span>
                </div>
                <x-status-badge :status="$order->status()->value" />
            </div>
            @include('partials.order-shipments', ['timeline' => true, 'afterSale' => true])
            @include('partials.order-payment')
            {{-- The order of a special request: the deposit is paid already (docs/15-pre-launch.md, part 58.9, D-555). --}}
            @if ($order->hasDeposit())
                @if ($order->status() === \App\Enums\MerchantOrderStatus::Cancelled && $order->specialRequest)
                    @include('partials.special-refund', ['request' => $order->specialRequest])
                @else
                    <div class="rev"><div>
                        <h3>{{ __('special.amounts') }}</h3>
                        {{ __('special.price') }}: <x-amount :stored="$order->itemsShown()" /><br>
                        {{ __('store.cart.shipping') }}: @if ($order->shipsFree()){{ __('store.free_shipping.free') }}@else<x-amount :stored="$order->shippingShown()" />@endif<br>
                        {{ __('special.paid') }}: <x-amount :stored="$order->deposit()" /><br>
                        <strong>{{ __('special.due') }}: <x-amount :stored="$order->liveTotal()" /></strong>
                        @if ($order->specialRequest)
                            @include('partials.special-terms', ['request' => $order->specialRequest])
                        @endif
                    </div></div>
                @endif
            @endif
            <div class="co-acts">
                @if ($mine)
                    <x-button :href="route('account.order', $order->number)">{{ __('store.track.details') }}</x-button>
                @endif
                <x-button :href="route('order.print', $order->number)" variant="line">{{ __('store.orders.print') }}</x-button>
                <x-button :href="route('track')" variant="line">{{ __('store.track.another') }}</x-button>
            </div>
            <livewire:cancel-order :number="$order->number" />
        </div>
    </main>
@endsection
