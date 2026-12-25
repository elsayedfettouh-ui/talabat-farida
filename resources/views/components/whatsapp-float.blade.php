@props(['text' => null])
{{-- The floating WhatsApp button on store pages (docs/15-pre-launch.md, part 17; D-382 to D-389).
     Shown only when /admin/settings has a WhatsApp number. The product page passes its own message.
     The icon fills 60% of the circle at every size (D-530); its size is inline, so it needs no new public/build. --}}
@php($number = \App\Models\Setting::read('contact_whatsapp'))
@if ($number)
    <a class="wa-float" href="{{ \App\Support\WhatsApp::link($number, $text ?: \App\Content\Content::whatsappGeneral()) }}" target="_blank" rel="noopener" aria-label="{{ __('store.wa_float.label') }}" title="{{ __('store.wa_float.label') }}"><svg style="width:75%;height:75%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20.5l1.3-4.2A8.6 8.6 0 1 1 8 19.3z"/><path d="M9 8.6c0 3.3 2.9 6.2 6.2 6.4l1.1-1.6-1.9-.9-.8.8a4.4 4.4 0 0 1-2.4-2.4l.8-.8-.9-1.9z"/></svg></a>
@endif
