@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout')])

@section('title', __('panel.admin.area'))

@section('content')
    <div class="auth">
        <h1 tabindex="-1">{{ auth('admin')->user()->name }}</h1>
        <p class="note">{{ __('panel.admin.home_note') }}</p>
    </div>
@endsection
