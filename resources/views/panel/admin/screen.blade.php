{{-- One admin panel screen with the sidebar (docs/08-admin.md, part 2). --}}
@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout'), 'nav' => true])

@section('title', $title)

@section('content')
    @livewire($component, $params ?? [])
@endsection
