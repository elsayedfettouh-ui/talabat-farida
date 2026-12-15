@extends('pages.info.layout')

{{-- The text comes from /admin/content (docs/15-pre-launch.md, part 13). --}}
@section('body')
    <x-content-body :body="$content" />
@endsection
