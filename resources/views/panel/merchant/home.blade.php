{{-- The merchant's home: product counts and the latest decisions (docs/13-merchant.md, part 3.1, D-112). --}}
@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => route('merchant.logout'), 'nav' => 'merchant'])

@section('title', __('merchant.home.title'))

@section('content')
    <h1 tabindex="-1">{{ $user->merchant->trade_name }}</h1>
    <p class="muted">{{ __('merchant.home.hello', ['name' => $user->name]) }}</p>

    @php($products = $user->allows(\App\Enums\MerchantPermission::Products))
    @if ($newOrders !== null || $products)
        <ul class="pcards">
            {{-- New orders first (docs/06-orders.md, part 10). --}}
            @if ($newOrders !== null)
                <li><a href="{{ route('merchant.orders', ['tab' => 'new']) }}"><b class="num">{{ $newOrders }}</b> {{ __('merchant.home.new_orders') }}</a></li>
            @endif
            @if ($products)
                @foreach (['pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected', 'suspended' => 'suspended'] as $status => $tab)
                    <li><a href="{{ route('merchant.products', ['tab' => $tab]) }}"><b class="num">{{ $counts[$status] ?? 0 }}</b> {{ __('merchant.products.tabs.'.$tab) }}</a></li>
                @endforeach
                <li><a href="{{ route('merchant.products', ['tab' => 'edits']) }}"><b class="num">{{ $edits }}</b> {{ __('merchant.products.tabs.edits') }}</a></li>
            @endif
        </ul>
    @endif

    @if ($decisions->isNotEmpty())
        <section>
            <h2>{{ __('merchant.home.decisions') }}</h2>
            <ul class="pfeed">
                @foreach ($decisions as $d)
                    <li><time class="num" datetime="{{ $d['at']->toIso8601String() }}">{{ $d['at']->display()->format('Y-m-d H:i') }}</time>{{ $d['text'] }}</li>
                @endforeach
            </ul>
        </section>
    @elseif (! collect(\App\Enums\MerchantPermission::cases())->contains(fn ($p) => $user->allows($p)))
        <p class="note">{{ __('merchant.home.no_access') }} <a class="link" href="{{ route('merchant.account') }}">{{ __('merchant.nav.account') }}</a></p>
    @endif
@endsection
