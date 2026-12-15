@extends('layouts.app')

@section('title', $title)
@if ($description ?? null)
    @section('description', $description)
@endif
@if ($noindex ?? false)
    @section('noindex', true)
@else
    @push('head')
        <x-share-tags :title="$title" :description="$description ?? null" />
    @endpush
@endif

@section('content')
    <main class="wrap">
        <x-breadcrumb :items="[[$title, null]]" />
        <livewire:catalog-listing :title="$title" :category="$category" :query="$query ?? null" />
    </main>
@endsection
