<x-empty>
    <p class="num" style="font-size:48px;font-weight:800;line-height:1;color:var(--c1)">{{ $code }}</p>
    <h1 style="font-size:28px">{{ $title }}</h1>
    <p class="muted">{{ $text }}</p>
    <x-button :href="$back">{{ $backLabel }}</x-button>
</x-empty>
