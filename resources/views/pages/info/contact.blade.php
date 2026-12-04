@extends('pages.info.layout')

@php
    $ico = fn ($d) => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$d.'</svg>';
@endphp

@section('body')
    <p>إذا عندك سؤال عن منتج أو طلب، تواصل معنا بالطريقة اللي تناسبك.</p>
    <div class="contact">
        <div>{!! $ico('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>') !!}<span><h2>الجوال</h2><x-tbd>رقم الجوال</x-tbd></span></div>
        <div>{!! $ico('<path d="M3 21l1.6-4.8A8.5 8.5 0 1 1 8 19.5z"/>') !!}<span><h2>واتساب</h2><x-tbd>رقم الواتساب</x-tbd></span></div>
        <div>{!! $ico('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>') !!}<span><h2>البريد</h2><x-tbd>البريد الإلكتروني</x-tbd></span></div>
        <div>{!! $ico('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') !!}<span><h2>أوقات الرد</h2><x-tbd>الأيام والساعات</x-tbd></span></div>
    </div>
    <p class="note">إذا سؤالك عن طلب، جهز رقم الطلب. وتقدر تشوف حالته من <a class="link" href="{{ route('track') }}">تتبع الطلب</a>.</p>
@endsection
