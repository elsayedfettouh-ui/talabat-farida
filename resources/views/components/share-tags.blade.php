@props(['title', 'description' => null, 'image' => null])
{{-- What a shared link shows on WhatsApp, Facebook, Instagram and TikTok (docs/15-pre-launch.md, part 16.3). --}}
@php($image ??= \App\Support\ShareImage::store())
<meta property="og:site_name" content="{{ __('store.name') }}">
<meta property="og:locale" content="{{ \App\Support\Language::english() ? 'en_US' : 'ar_EG' }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:title" content="{{ $title }}">
@if ($description)<meta property="og:description" content="{{ $description }}">@endif
<meta property="og:image" content="{{ $image['url'] }}">
<meta property="og:image:type" content="{{ $image['type'] }}">
<meta property="og:image:width" content="{{ $image['width'] }}">
<meta property="og:image:height" content="{{ $image['height'] }}">
