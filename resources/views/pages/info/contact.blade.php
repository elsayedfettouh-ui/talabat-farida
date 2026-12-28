@extends('pages.info.layout')

@php
    $ico = fn ($d) => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
@endphp

{{-- The texts come from /admin/content, the phone, WhatsApp and email from /admin/settings (docs/15-pre-launch.md, part 13, D-337). --}}
@section('body')
    <x-content-body :body="$content" />
    <div class="contact">
        @if ($phone)
            <div>{!! $ico('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>') !!}<span><h2>{{ __('store.info.contact_phone') }}</h2><a class="link" href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a></span></div>
        @endif
        @if ($whatsapp)
            <div>{!! $ico('<path d="M3 21l1.6-4.8A8.5 8.5 0 1 1 8 19.5z"/>') !!}<span><h2>{{ __('store.info.contact_whatsapp') }}</h2><a class="link" href="{{ \App\Support\WhatsApp::link($whatsapp) }}" target="_blank" rel="noopener" dir="ltr">{{ $whatsapp }}</a></span></div>
        @endif
        @if ($email)
            <div>{!! $ico('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>') !!}<span><h2>{{ __('store.info.contact_email') }}</h2><a class="link" href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a></span></div>
        @endif
            <div>{!! $ico('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') !!}<span><h2>{{ __('store.info.contact_hours') }}</h2>{{ $content['fields']['hours'] }}</span></div>
    </div>
    <p class="note">@if ($content['fields']['note'] !== ''){{ $content['fields']['note'] }} @endif<a class="link" href="{{ route('track') }}">{{ __('store.content.links.track') }}</a></p>
@endsection
