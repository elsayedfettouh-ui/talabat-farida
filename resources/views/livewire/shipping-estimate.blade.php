{{-- Shipping on the product page (docs/15-pre-launch.md, part 24.2): the open governorates, then this product's shipping and the delivery time. --}}
<div class="ship-est">
    <div class="ship-row">
        <label for="ship-gov"><strong>{{ __('store.ship_estimate.label') }}</strong></label>
        <select class="input ship-select" id="ship-gov" wire:model.live="governorate" aria-describedby="ship-out ship-note">
            <option value="">{{ __('store.ship_estimate.choose') }}</option>
            @foreach ($governorates as $g)
                <option value="{{ $g->name }}">{{ $g->name }}</option>
            @endforeach
        </select>
    </div>
    <p class="ship-out" id="ship-out" aria-live="polite">@if ($chosen){!! __('store.ship_estimate.to', ['name' => e($chosen->name), 'fee' => '<bdi class="num">'.e($fee.' '.\App\Support\Currency::symbol()).'</bdi>']) !!}@if ($chosen->delivery_days){{ __('store.ship_estimate.days', ['days' => $chosen->delivery_days]) }}@endif{{ __('store.ship_estimate.end') }}@endif</p>
    <p class="small muted" id="ship-note">{{ __('store.ship_estimate.note') }}</p>
</div>
