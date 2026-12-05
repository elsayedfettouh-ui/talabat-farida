@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => route('merchant.logout')])

@section('title', __('panel.merchant.status_title'))

@section('content')
    <div class="auth">
        <h1 tabindex="-1">{{ __('panel.merchant.status_title') }}</h1>
        <p>{{ $merchant->trade_name }}</p>
        <p class="note">{{ __('panel.merchant.status.'.$merchant->status->value) }}</p>
        {{-- The reason of a rejection or a suspension (D-056, D-097). --}}
        @if ($merchant->rejection_reason && in_array($merchant->status, [\App\Enums\MerchantStatus::Rejected, \App\Enums\MerchantStatus::Suspended], true))
            <p><strong>{{ __('panel.merchant.reason') }}</strong> {{ $merchant->rejection_reason }}</p>
        @endif
        @if ($merchant->status === \App\Enums\MerchantStatus::Rejected)
            <a class="btn" href="{{ route('merchant.status.edit') }}">{{ __('panel.merchant.edit') }}</a>
        @endif
    </div>
@endsection
