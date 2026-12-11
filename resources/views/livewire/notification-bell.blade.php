{{-- The bell of an area (docs/15-pre-launch.md, part 9.3): unread count every minute (D-252), the latest 8 on click. --}}
<div class="bell" wire:poll.60s x-data x-on:keydown.escape.window="if ($wire.open) $wire.close()" x-on:click.outside="if ($wire.open) $wire.close()">
    @if ($signedIn)
        <button class="act bell-btn" type="button" wire:click="toggle" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="bell-menu"
            aria-label="{{ $count ? __('notifications.bell_unread', ['n' => $count]) : __('notifications.bell') }}">
            <svg class="ic" aria-hidden="true"><path d="M6 16.5V11a6 6 0 1 1 12 0v5.5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/></svg>
            @if ($count)
                <span class="count num" aria-hidden="true">{{ \App\Notifications\Inbox::badge($count) }}</span>
            @endif
        </button>
        @if ($open)
            <div class="bell-menu" id="bell-menu">
                @forelse ($items as $n)
                    @include('livewire.partials.notification', ['n' => $n, 'area' => $area, 'time' => $n->created_at->diffForHumans()])
                @empty
                    <p class="muted">{{ __('notifications.none') }}</p>
                @endforelse
                <div class="bell-foot">
                    @if ($count)
                        <button class="link" type="button" wire:click="readAll">{{ __('notifications.read_all') }}</button>
                    @endif
                    <a class="link" href="{{ route($area.'.notifications') }}">{{ __('notifications.all') }}</a>
                </div>
            </div>
        @endif
    @endif
</div>
