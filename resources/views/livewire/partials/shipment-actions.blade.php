{{--
    One shipment's status buttons from the transitions table, and its reason box for cancel and
    return (docs/06-orders.md, parts 3 and 6). "Shipped" changes the status only (D-233).
    Used by MovesShipments pages.
    $part: the shipment; $who: Transitions::ADMIN or Transitions::MERCHANT.
--}}
@php($moves = $part->order->payment_status->shownToMerchants() ? \App\Orders\Transitions::next($part, $who) : [])
@if ($moves)
    <div class="pactions">
        @foreach ($moves as $to)
            @php($verb = \App\Orders\Transitions::verb($part->status, $to))
            <button type="button" @class(['btn', 'line' => in_array($verb, ['cancel', 'return', 'back'], true), 'danger' => in_array($verb, ['cancel', 'return'], true)])
                wire:click="move({{ $part->id }}, '{{ $part->status->value }}', '{{ $to->value }}')" wire:loading.attr="disabled"
                @if ($verb === 'back') data-confirm="{{ __('orders.back_confirm', ['status' => $to->label()]) }}" @elseif (! in_array($verb, ['cancel', 'return'], true)) data-confirm="{{ __('confirm.move', ['status' => $to->label()]) }}" @endif>
                {{ __('orders.moves.'.$verb, ['status' => $to->label()]) }}
            </button>
        @endforeach
    </div>
@endif

@if ($askPart === $part->id && in_array($askTo, ['cancelled', 'returned'], true))
    @php($kind = $askTo === 'returned' ? 'return' : 'cancel')
    <form class="pbox preasonbox" wire:submit="confirmReason" novalidate>
        <h3>{{ __('orders.'.$kind.'_title') }}</h3>
        <label for="reason-{{ $part->id }}" class="sr">{{ __('orders.reason') }}</label>
        <textarea class="input" id="reason-{{ $part->id }}" rows="3" wire:model="reason" maxlength="255" aria-describedby="reason-hint-{{ $part->id }} e-reason-{{ $part->id }}" @error('reason') aria-invalid="true" @enderror autofocus></textarea>
        <small class="muted" id="reason-hint-{{ $part->id }}">{{ __('orders.'.$kind.'_hint') }}</small>
        <span class="error" id="e-reason-{{ $part->id }}">@error('reason'){{ $message }}@enderror</span>
        <div class="pactions">
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('orders.moves.'.$kind) }}</button>
            <button class="btn line" type="button" wire:click="stopAsking">{{ __('orders.keep') }}</button>
        </div>
    </form>
@endif
