{{-- One notification row, in the bell menu and on the notifications page; unread ones are marked (D-256). --}}
<a class="note-row @if (! $n->read_at) unread @endif" href="{{ route($area.'.notifications.open', $n->id) }}">
    <span>@if (! $n->read_at)<span class="sr">{{ __('notifications.unread') }}: </span>@endif{{ \App\Notifications\Inbox::text($n) }}</span>
    <time class="muted num" datetime="{{ $n->created_at->toIso8601String() }}">{{ $time }}</time>
</a>
