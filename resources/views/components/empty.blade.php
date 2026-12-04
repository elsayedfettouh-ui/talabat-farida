@props(['art' => null])
<div class="empty">
    @if ($art)
        <div style="width:140px"><x-art :name="$art" /></div>
    @endif
    {{ $slot }}
</div>
