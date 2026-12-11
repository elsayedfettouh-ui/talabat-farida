@extends('pages.info.layout')

@php
    $ico = fn ($d) => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
@endphp

@section('body')
    <p>إذا كان لديك سؤال عن منتج أو طلب، تواصل معنا بالطريقة التي تناسبك.</p>
    <div class="contact">
        <div>{!! $ico('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>') !!}<span><h2>الهاتف</h2><a class="link" href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a></span></div>
        <div>{!! $ico('<path d="M3 21l1.6-4.8A8.5 8.5 0 1 1 8 19.5z"/>') !!}<span><h2>واتساب</h2><a class="link" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" dir="ltr">{{ $phone }}</a></span></div>
        @if ($email)
            <div>{!! $ico('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>') !!}<span><h2>البريد الإلكتروني</h2><a class="link" href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a></span></div>
        @endif
        <div>{!! $ico('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') !!}<span><h2>مواعيد الرد</h2>24 ساعة، طوال أيام الأسبوع</span></div>
    </div>
    <p class="note">إذا كان سؤالك عن طلب، فاجعل رقم الطلب جاهزاً. ويمكنك معرفة حالته من <a class="link" href="{{ route('track') }}">تتبع الطلب</a>.</p>
@endsection
