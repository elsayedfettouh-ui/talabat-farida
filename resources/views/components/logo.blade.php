@props(['footer' => false])
@php($bg = $footer ? '#fff' : 'var(--c1)')
@php($fg = $footer ? 'var(--c1)' : 'var(--c2)')
<a class="logo" href="{{ route('home') }}" aria-label="{{ __('store.name') }}">
    {{-- Temporary mark until a logo exists (Q-01): a solid house. --}}
    <svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 2 38 17v19a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V17z" fill="{{ $bg }}"/><path d="M15 39V27a5 5 0 0 1 10 0v12z" fill="{{ $fg }}"/></svg>
    <span>طلبات <b>فريدة</b></span>
</a>
