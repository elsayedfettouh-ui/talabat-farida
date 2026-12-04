@extends('layouts.app')

@section('title', __('store.track.title'))
@section('noindex', true)

@section('content')
    <main class="wrap" style="padding-block-start:40px">
        <livewire:track-order :no="(string) $no" />
    </main>
@endsection
