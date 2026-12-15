@extends('layouts.app')

@section('title', $title)
@section('noindex', true)
@section('no_whatsapp', true)

@section('content')
    <main class="wrap" style="padding-block:32px">
        @include('errors.body')
    </main>
@endsection
