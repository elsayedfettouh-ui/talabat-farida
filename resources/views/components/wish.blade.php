{{--
    The wishlist heart (docs/15-pre-launch.md, part 31). A plain form that works without JavaScript;
    with it, the heart changes in place. A guest is sent to sign in and back (D-465).
    $line: the product page's button with words, instead of the round heart on a card.
--}}
@props(['id', 'name', 'line' => false])
@php($on = app(\App\Account\Wishlist::class)->has($id))
<form method="post" action="{{ route('wishlist.toggle', $id) }}" @class(['wish' => ! $line, 'wishline' => $line])
    x-data="{ on: @js($on), busy: false }"
    x-on:submit.prevent="if (busy) return; busy = true;
        fetch($el.action, { method: 'POST', body: new FormData($el), headers: { Accept: 'application/json' } })
            .then(async r => { const d = await r.json().catch(() => ({})); if (r.status === 401 && d.login) { location.href = d.login; return; } if (r.ok) { on = d.saved; $dispatch('toast', { message: d.message }); } })
            .finally(() => busy = false)">
    @csrf
    <button type="submit" aria-pressed="{{ $on ? 'true' : 'false' }}" x-bind:aria-pressed="on ? 'true' : 'false'"
        aria-label="{{ __('store.wishlist.label', ['name' => $name]) }}" title="{{ __('store.wishlist.label', ['name' => $name]) }}">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.4-9-9.2C1.6 7.4 3.8 4 7.2 4c2 0 3.6 1.1 4.8 2.8C13.2 5.1 14.8 4 16.8 4c3.4 0 5.6 3.4 4.2 6.8-2 4.8-9 9.2-9 9.2z"/></svg>
        @if ($line)
            <span x-text="on ? @js(__('store.wishlist.saved')) : @js(__('store.wishlist.add'))">{{ $on ? __('store.wishlist.saved') : __('store.wishlist.add') }}</span>
        @endif
    </button>
</form>
