@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => route('merchant.logout')])

@section('title', __('panel.merchant.area'))

@section('content')
    <div class="auth">
        <h1 tabindex="-1">{{ auth('merchant')->user()->merchant->trade_name }}</h1>
        <p class="muted">{{ auth('merchant')->user()->name }}</p>
        <p class="note">{{ __('panel.merchant.home_note') }}</p>
    </div>
@endsection
