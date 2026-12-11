@extends('layouts.app')

@section('title', __('notifications.title'))
@section('noindex', true)

@section('content')
    <main class="wrap acc" style="padding-block-start:32px">
        <livewire:notification-list area="account" />
    </main>
@endsection
