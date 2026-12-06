{{--
    One shipment's status buttons from the transitions table, its reason box for cancel and
    return (docs/06-orders.md, parts 3 and 6), and its carrier and tracking box when shipping
    (docs/07-payments-shipping.md, part 8). Used by MovesShipments pages.
    Card orders waiting for payment have no buttons: merchants do not see them yet.
    $part: the shipment; $who: Transitions::ADMIN or Transitions::MERCHANT.
--}}
@php($open = $part->order->payment_status->shownToMerchants())
@php($moves = $open ? \App\Orders\Transitions::next($part, $who) : [])
@if ($moves || ($open && $part->status === \App\Enums\MerchantOrderStatus::Shipped))
    <div class="pactions">
        @foreach ($moves as $to)
            @php($verb = \App\Orders\Transitions::verb($part->status, $to))
            <button type="button" @class(['btn', 'line' => in_array($verb, ['cancel', 'return', 'back'], true)])
                wire:click="move({{ $part->id }}, '{{ $part->status->value }}', '{{ $to->value }}')" wire:loading.attr="disabled"
                @if ($verb === 'back') wire:confirm="{{ __('orders.back_confirm', ['status' => $to->label()]) }}" @endif>
                {{ __('orders.moves.'.$verb, ['status' => $to->label()]) }}
            </button>
        @endforeach
        @if ($part->status === \App\Enums\MerchantOrderStatus::Shipped)
            <button type="button" class="btn line" wire:click="editTracking({{ $part->id }})" wire:loading.attr="disabled">{{ __('payments.tracking.edit') }}</button>
        @endif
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

@if ($askPart === $part->id && in_array($askTo, ['shipped', 'track'], true))
    <form class="pbox preasonbox" wire:submit="{{ $askTo === 'shipped' ? 'confirmShip' : 'saveTracking' }}" novalidate>
        <h3>{{ $askTo === 'shipped' ? __('orders.moves.ship') : __('payments.tracking.edit') }}</h3>
        <div class="pgrid">
            <div>
                <label for="carrier-{{ $part->id }}">{{ __('payments.tracking.carrier') }} <span class="muted">{{ __('payments.tracking.optional') }}</span></label>
                <input class="input" id="carrier-{{ $part->id }}" type="text" maxlength="50" wire:model="carrier" aria-describedby="e-carrier-{{ $part->id }}" @error('carrier') aria-invalid="true" @enderror autofocus>
                <span class="error" id="e-carrier-{{ $part->id }}">@error('carrier'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="tracking-{{ $part->id }}">{{ __('payments.tracking.number') }} <span class="muted">{{ __('payments.tracking.optional') }}</span></label>
                <input class="input" id="tracking-{{ $part->id }}" type="text" dir="ltr" maxlength="50" wire:model="trackingNumber" aria-describedby="e-tracking-{{ $part->id }}" @error('trackingNumber') aria-invalid="true" @enderror>
                <span class="error" id="e-tracking-{{ $part->id }}">@error('trackingNumber'){{ $message }}@enderror</span>
            </div>
        </div>
        <div class="pactions">
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ $askTo === 'shipped' ? __('orders.moves.ship') : __('payments.tracking.save') }}</button>
            <button class="btn line" type="button" wire:click="stopAsking">{{ __('orders.keep') }}</button>
        </div>
    </form>
@endif
