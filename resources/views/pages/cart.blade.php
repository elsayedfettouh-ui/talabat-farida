@extends('layouts.app')

@section('title', __('store.cart.title'))
@section('noindex', true)

@section('content')
    <main class="wrap" style="padding-block-start:32px">
        <h1 style="font-size:34px;margin-bottom:16px">{{ __('store.cart.title') }}</h1>
        <livewire:cart-page />
    </main>
@endsection
