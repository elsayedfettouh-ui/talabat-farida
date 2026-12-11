@extends('layouts.app')

@section('title', $title)
@section('description', $description)

@section('content')
    <main class="wrap">
        <x-breadcrumb :items="[[$title, null]]" />
        <div class="info">
            <nav class="info-nav" aria-label="{{ __('store.info.nav') }}">
                @foreach (\App\Http\Controllers\InfoController::PAGES as $slug)
                    <a href="{{ route('info.'.$slug) }}"@if ($slug === $page) aria-current="page"@endif>{{ __('store.info.pages.'.$slug) }}</a>
                @endforeach
            </nav>
            <article class="doc">
                <h1 tabindex="-1">{{ $title }}</h1>
                @yield('body')
                @if ($page === 'about')<p class="note">{{ __('store.info.draft') }}</p>@endif
            </article>
        </div>
    </main>
@endsection
