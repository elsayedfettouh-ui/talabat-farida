{{-- The merchant's home: product counts and the latest decisions (docs/13-merchant.md, part 3.1, D-112). --}}
@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => route('merchant.logout'), 'nav' => 'merchant'])

@section('title', __('merchant.home.title'))

@section('content')
    <h1 tabindex="-1">{{ $user->merchant->trade_name }}</h1>
    <p class="muted">{{ __('merchant.home.hello', ['name' => $user->name]) }}</p>

    @if ($user->allows(\App\Enums\MerchantPermission::Products))
        <ul class="pcards">
            @foreach (['pending' => 'pending', 'approved' => 'approved', 'rejected' => 'rejected', 'suspended' => 'suspended'] as $status => $tab)
                <li><a href="{{ route('merchant.products', ['tab' => $tab]) }}"><b class="num">{{ $counts[$status] ?? 0 }}</b> {{ __('merchant.products.tabs.'.$tab) }}</a></li>
            @endforeach
            <li><a href="{{ route('merchant.products', ['tab' => 'edits']) }}"><b class="num">{{ $edits }}</b> {{ __('merchant.products.tabs.edits') }}</a></li>
        </ul>
    @endif

    @if ($decisions->isNotEmpty())
        <section>
            <h2>{{ __('merchant.home.decisions') }}</h2>
            <ul class="pfeed">
                @foreach ($decisions as $d)
                    <li><time class="num" datetime="{{ $d['at']->toIso8601String() }}">{{ $d['at']->format('Y-m-d H:i') }}</time>{{ $d['text'] }}</li>
                @endforeach
            </ul>
        </section>
    @elseif (! $user->allows(\App\Enums\MerchantPermission::Products) && ! $user->allows(\App\Enums\MerchantPermission::Store))
        <p class="note">{{ __('merchant.home.no_access') }} <a class="link" href="{{ route('merchant.account') }}">{{ __('merchant.nav.account') }}</a></p>
    @endif
@endsection
