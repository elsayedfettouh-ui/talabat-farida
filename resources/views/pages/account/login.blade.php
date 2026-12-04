@extends('layouts.app')

@section('title', __('store.login.title'))
@section('noindex', true)

@section('content')
    <main class="wrap" style="padding-block-start:40px">
        <livewire:login />
    </main>
@endsection
