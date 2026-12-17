{{-- What waits for the super admin (docs/08-admin.md, part 2.1, D-104). --}}
@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout'), 'nav' => true])

@section('title', __('admin.home.title'))

@section('content')
    <h1 tabindex="-1">{{ __('admin.home.title') }}</h1>
    <p class="muted">{{ auth('admin')->user()->name }}</p>
    <ul class="pcards">
        <li><a href="{{ route('admin.orders', ['tab' => 'pending']) }}"><b class="num">{{ $pending }}</b> {{ trans_choice('admin.home.pending', $pending) }}</a></li>
        <li><a href="{{ route('admin.merchants', ['status' => 'pending']) }}"><b class="num">{{ $merchants }}</b> {{ trans_choice('admin.home.merchants', $merchants) }}</a></li>
        <li><a href="{{ route('admin.products', ['tab' => 'new']) }}"><b class="num">{{ $products }}</b> {{ trans_choice('admin.home.products', $products) }}</a></li>
        <li><a href="{{ route('admin.products', ['tab' => 'edits']) }}"><b class="num">{{ $edits }}</b> {{ trans_choice('admin.home.edits', $edits) }}</a></li>
        <li><a href="{{ route('admin.merchants', ['status' => 'changes']) }}"><b class="num">{{ $changes }}</b> {{ trans_choice('admin.home.changes', $changes) }}</a></li>
    </ul>
    @if ($pending + $merchants + $products + $edits + $changes === 0)
        <p class="note">{{ __('admin.home.clear') }}</p>
    @endif
@endsection
