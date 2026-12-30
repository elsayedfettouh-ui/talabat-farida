{{-- The price message as it reaches the buyer, on a made-up request (docs/15-pre-launch.md, part 58.12, D-561). --}}
@extends('layouts.panel', ['area' => __('panel.admin.area'), 'logout' => route('admin.logout'), 'nav' => true])

@section('title', __('admin.content.pages.special_quote'))

@section('content')
    <h1 tabindex="-1">{{ __('admin.content.pages.special_quote') }}</h1>
    <p class="muted small">{{ __('special.admin.quote_preview') }}</p>
    {{-- WhatsApp shows *text* in bold. --}}
    <section class="pbox" style="max-width:520px"><p style="margin:0;white-space:pre-line;overflow-wrap:anywhere">{!! preg_replace('/\*([^*\n]+)\*/u', '<strong>$1</strong>', e($message)) !!}</p></section>
@endsection
