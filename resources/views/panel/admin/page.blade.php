@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => auth('admin')->check() ? route('admin.logout') : null])

@section('title', __($title))

@section('content')
    @livewire($component)
@endsection
