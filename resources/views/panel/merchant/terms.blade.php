{{-- The merchant terms of sale (docs/15-pre-launch.md, part 10.3, D-258): open to anyone, since a
     merchant reads them before having an account. An approved store sees them with its sidebar. --}}
@php
    $me = auth('merchant')->user();
    $inPanel = $me && $me->merchant->status === \App\Enums\MerchantStatus::Approved;
    // The text comes from /admin/content (docs/15-pre-launch.md, part 13).
    $terms = \App\Content\Content::get('merchant_terms');
@endphp
@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => $me ? route('merchant.logout') : null, 'nav' => $inPanel ? 'merchant' : false])

@section('title', $terms['fields']['title'])

@section('content')
    <div @class(['terms', 'auth wide' => ! $inPanel])>
        <h1 tabindex="-1">{{ $terms['fields']['title'] }}</h1>
        <x-content-body :body="$terms" />
    </div>
@endsection
