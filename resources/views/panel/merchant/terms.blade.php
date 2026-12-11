{{-- The merchant terms of sale (docs/15-pre-launch.md, part 10.3, D-258): open to anyone, since a
     merchant reads them before having an account. An approved store sees them with its sidebar. --}}
@php
    $me = auth('merchant')->user();
    $inPanel = $me && $me->merchant->status === \App\Enums\MerchantStatus::Approved;
@endphp
@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => $me ? route('merchant.logout') : null, 'nav' => $inPanel ? 'merchant' : false])

@section('title', __('terms.title'))

@section('content')
    <div @class(['terms', 'auth wide' => ! $inPanel])>
        <h1 tabindex="-1">{{ __('terms.title') }}</h1>
        @foreach (__('terms.sections') as $section)
            <h2>{{ $section['title'] }}</h2>
            @foreach ($section['text'] ?? [] as $text)
                <p>{{ $text }}</p>
            @endforeach
            @if (! empty($section['list']))
                <ul>
                    @foreach ($section['list'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    </div>
@endsection
