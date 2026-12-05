@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => null])

@section('title', __($title))

@section('content')
    @livewire($component)
@endsection
