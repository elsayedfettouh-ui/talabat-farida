{{-- What waits for the super admin (docs/08-admin.md, part 2.1, D-104). --}}
@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout'), 'nav' => true])

@section('title', __('admin.home.title'))

@section('content')
    <h1 tabindex="-1">{{ __('admin.home.title') }}</h1>
    <p class="muted">{{ auth('admin')->user()->name }}</p>
    {{-- A staff account sees the cards of its permissions only (docs/08-admin.md, part 6.1, D-509). --}}
    @php($orders = \App\Http\Middleware\AdminCan::may('orders'))
    @php($review = \App\Http\Middleware\AdminCan::may('review'))
    @if ($orders || $review)
        <ul class="pcards">
            @if ($orders)
                <li><a href="{{ route('admin.orders', ['tab' => 'pending']) }}"><b class="num">{{ $pending }}</b> {{ trans_choice('admin.home.pending', $pending) }}</a></li>
                <li><a href="{{ route('admin.requests', ['tab' => 'new']) }}"><b class="num">{{ $requests }}</b> {{ trans_choice('admin.home.requests', $requests) }}</a></li>
            @endif
            @if ($review)
                <li><a href="{{ route('admin.merchants', ['status' => 'pending']) }}"><b class="num">{{ $merchants }}</b> {{ trans_choice('admin.home.merchants', $merchants) }}</a></li>
                <li><a href="{{ route('admin.products', ['tab' => 'new']) }}"><b class="num">{{ $products }}</b> {{ trans_choice('admin.home.products', $products) }}</a></li>
                <li><a href="{{ route('admin.products', ['tab' => 'edits']) }}"><b class="num">{{ $edits }}</b> {{ trans_choice('admin.home.edits', $edits) }}</a></li>
                <li><a href="{{ route('admin.merchants', ['status' => 'changes']) }}"><b class="num">{{ $changes }}</b> {{ trans_choice('admin.home.changes', $changes) }}</a></li>
            @endif
        </ul>
        @if (($orders ? $pending + $requests : 0) + ($review ? $merchants + $products + $edits + $changes : 0) === 0)
            <p class="note">{{ __('admin.home.clear') }}</p>
        @endif
    @else
        <p class="note">{{ __('admin.home.pick') }}</p>
    @endif
@endsection
