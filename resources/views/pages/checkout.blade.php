@extends('layouts.app')

@section('title', __('store.checkout.title'))
@section('noindex', true)
@section('no_whatsapp', true)

@section('content')
    <main class="wrap" style="padding-block-start:32px">
        <h1 style="font-size:34px;margin-bottom:20px">{{ __('store.checkout.title') }}</h1>
        <livewire:checkout />
    </main>
@endsection
