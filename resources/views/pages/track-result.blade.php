@extends('layouts.app')

@section('title', __('store.track.title').' '.$order->no)
@section('noindex', true)

@section('content')
    @php($steps = $order->steps())
    @php($current = array_search($order->status, \App\Orders\Order::STEPS, true))
    <main class="wrap" style="padding-block-start:32px">
        <div class="trk">
            <div class="head">
                <div>
                    <h1 tabindex="-1" style="font-size:clamp(24px,3vw,32px)">{{ __('store.account.order_no') }} <bdi class="num">{{ $order->no }}</bdi></h1>
                    <span class="muted">{{ __('store.track.date') }} {{ $order->dateText() }}</span>
                </div>
                <x-status-badge :status="$order->status" />
            </div>
            <ol class="tl">
                @foreach (\App\Orders\Order::STEPS as $i => $step)
                    <li @class(['done' => $i <= $current]) @if ($i === $current) aria-current="step" @endif>
                        <span class="dot">
                            @if ($i <= $current)
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5 9-10"/></svg>
                            @endif
                        </span>
                        <div>
                            <strong>{{ __('store.status.'.$step) }}</strong>
                            <span class="small muted">{{ $steps[$step] ?? __('store.track.not_yet') }}</span>
                        </div>
                    </li>
                @endforeach
            </ol>
            <div class="co-acts">
                @if ($mine)
                    <x-button :href="route('account.order', $order->no)">{{ __('store.track.details') }}</x-button>
                @endif
                <x-button :href="route('track')" variant="line">{{ __('store.track.another') }}</x-button>
            </div>
        </div>
    </main>
@endsection
