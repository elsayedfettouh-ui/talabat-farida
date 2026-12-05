@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => auth('merchant')->check() ? route('merchant.logout') : null])

@section('title', __($title))

@section('content')
    @livewire($component, $params ?? [])
@endsection
