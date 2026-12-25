{{-- The way back at the top of an inner panel page (docs/15-pre-launch.md, part 46, D-528). $to names the page it goes to.
     The few styles are inline, so the change needs no new public/build. --}}
@props(['href', 'to' => null])
<p {{ $attributes->class('crumbs') }} style="display:flex;flex-wrap:wrap;align-items:center;gap:8px">
    <a class="btn line small" style="width:auto" href="{{ $href }}" data-back @if ($to) aria-label="{{ __('admin.back_to', ['page' => $to]) }}" @endif><x-panel-icon name="back" style="width:18px;height:18px" />{{ __('admin.back') }}</a>
    @if ($to)<span class="muted">{{ $to }}</span>@endif
</p>
