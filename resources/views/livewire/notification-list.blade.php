<div class="notes">
    @if ($area !== 'account')
        <x-panel-back :href="route($area.'.home')" :to="__($area.'.nav.home')" />
    @endif
    <div class="notes-head">
        <h1 tabindex="-1">{{ __('notifications.title') }}</h1>
        @if ($unread)
            <button class="btn line" type="button" wire:click="readAll">{{ __('notifications.read_all') }}</button>
        @endif
    </div>
    @if ($items->isEmpty())
        <p class="muted">{{ __('notifications.none') }}</p>
    @else
        <div class="notes-list" wire:loading.class="loading">
            @foreach ($items as $n)
                @include('livewire.partials.notification', ['n' => $n, 'area' => $area, 'time' => $n->created_at->display()->format('Y/m/d H:i')])
            @endforeach
        </div>
        {{ $items->links() }}
    @endif
</div>
