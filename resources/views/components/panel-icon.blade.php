{{-- Line icons of the panel menu, drawn for the panels on a 24px grid with the store icons' 1.8 stroke (docs/19-panels-redesign-2.md, part 6, D-372). --}}
@props(['name'])
@php
    $paths = [
        'home' => '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z"/>',
        'orders' => '<path d="M6 3.5h12v17l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 11.5h6M9 15h3.5"/>',
        'store' => '<path d="M4.5 9.5 6 4.5h12l1.5 5"/><path d="M4.5 9.5a2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0"/><path d="M5.5 12.5V20h13v-7.5M10 20v-4.5h4V20"/>',
        'review' => '<path d="M4 7.5 12 4l8 3.5v9L12 20l-8-3.5z"/><path d="m9 12 2.2 2.2L15.5 10"/>',
        'transfer' => '<path d="M7.5 4v16M4 7.5 7.5 4 11 7.5M16.5 20V4M13 16.5l3.5 3.5 3.5-3.5"/>',
        'tag' => '<path d="M3.5 12.6V4.5a1 1 0 0 1 1-1h8.1l8 8-9.1 9.1z"/><circle cx="8.2" cy="8.2" r="1.5"/>',
        'grid' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
        'alert' => '<path d="M10.3 4.9 3.2 17.5A2 2 0 0 0 5 20.5h14a2 2 0 0 0 1.8-3L13.7 4.9a2 2 0 0 0-3.4 0z"/><path d="M12 9.5v4M12 16.8v.2"/>',
        'upload' => '<path d="M12 15V4.5M7.5 9 12 4.5 16.5 9"/><path d="M4.5 14.5V19a1 1 0 0 0 1 1h13a1 1 0 0 0 1-1v-4.5"/>',
        'chart' => '<path d="M4 20h16"/><path d="M7.5 16.5v-5M12 16.5v-9M16.5 16.5V10"/>',
        'wallet' => '<path d="M17.5 8V6a1.5 1.5 0 0 0-1.5-1.5H6A2 2 0 0 0 4 6.5"/><rect x="4" y="8" width="16" height="11.5" rx="2"/><path d="M15.5 13.75h1"/>',
        'users' => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20c.9-3.2 3.4-5 6.5-5s5.6 1.8 6.5 5"/><path d="M15.5 5.3a3.5 3.5 0 0 1 0 6.4M17.8 15.4c1.6.7 2.8 2.2 3.4 4.6"/>',
        'truck' => '<path d="M10 6h10.5v10H10zM10 9.5H6.3L3.5 12.6V16H10"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
        'text' => '<path d="M5 6h14M5 10h14M5 14h9M5 18h6"/>',
        'sliders' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'trash' => '<path d="M4.5 7h15"/><path d="M9.5 7V4.5h5V7"/><path d="M6.5 7l1 12.5h9l1-12.5"/><path d="M10 11v5.5M14 11v5.5"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'box' => '<path d="M4 7.5 12 4l8 3.5v9L12 20l-8-3.5z"/><path d="M4 7.5 12 11l8-3.5M12 11v9"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20.5c1.2-4 4.3-6 8-6s6.8 2 8 6"/>',
        'file' => '<path d="M6 3.5h8l4 4v13H6z"/><path d="M14 3.5v4h4M9 12h6M9 16h6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'back' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'ic']) }} viewBox="0 0 24 24" aria-hidden="true" focusable="false">{!! $paths[$name] !!}</svg>
