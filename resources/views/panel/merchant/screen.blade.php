{{-- One merchant panel screen with the sidebar (docs/13-merchant.md, part 3). --}}
@extends('layouts.panel', ['area' => __('panel.merchant.area'), 'logout' => route('merchant.logout'), 'nav' => 'merchant'])

@section('title', $title)

@section('content')
    @livewire($component, $params ?? [])
@endsection
