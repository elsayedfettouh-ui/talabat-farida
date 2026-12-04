@extends('layouts.app')

@section('title', $title)
@section('description', $description)

@section('content')
    <main class="wrap">
        <x-breadcrumb :items="[[$title, null]]" />
        <livewire:catalog-listing :title="$title" :category="$category" />
    </main>
@endsection
