@extends('layouts.panel', ['area' => $area, 'logout' => $logout, 'nav' => $nav])

@section('title', $title)

@section('content')
    @include('errors.body')
@endsection
