{{-- Shipping on the product page (docs/15-pre-launch.md, part 24.2): the open governorates, then the shipping of one piece and the delivery time,
     or that its merchant does not deliver there (docs/14-egypt.md, part 5.1). --}}
<div class="ship-est">
    <div class="ship-row">
        <label for="ship-gov"><strong>{{ __('store.ship_estimate.label') }}</strong></label>
        <select class="input ship-select" id="ship-gov" wire:model.live="governorate" aria-describedby="ship-out ship-note">
            <option value="">{{ __('store.ship_estimate.choose') }}</option>
            @foreach ($governorates as $g)
                <option value="{{ $g->name }}">{{ \App\Support\Language::place($g->name) }}</option>
            @endforeach
        </select>
    </div>
    <p class="ship-out" id="ship-out" aria-live="polite">@if ($rate && ! $rate->delivers){{ __('store.ship_estimate.none', ['name' => \App\Support\Language::place($chosen->name)]) }}@elseif ($chosen){!! __('store.ship_estimate.to', ['name' => e(\App\Support\Language::place($chosen->name)), 'fee' => '<bdi class="num">'.e($fee.' '.\App\Support\Currency::symbol()).'</bdi>']) !!}@if ($rate->days){{ __('store.ship_estimate.days', ['days' => \App\Support\Language::days($rate->days)]) }}@endif{{ __('store.ship_estimate.end') }}@endif</p>
    <p class="small muted" id="ship-note">@if ($rate?->delivers && $rate->extraKgMinor > 0){{ __('store.ship_estimate.weight') }} @endif{{ __('store.ship_estimate.note') }}</p>
</div>
