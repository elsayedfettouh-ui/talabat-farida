@extends('layouts.app')

@section('title', __('store.account.missing'))
@section('noindex', true)

@section('content')
    <main class="wrap" style="padding-block-start:32px">
        <x-empty>
            <h1 style="font-size:26px">{{ __('store.account.missing') }}</h1>
            <x-button :href="url('/account#orders')">{{ __('store.account.orders') }}</x-button>
        </x-empty>
    </main>
@endsection
