{{-- "Order it for me", for the variant picked on the page (sel), if any (docs/15-pre-launch.md, part 58.7, D-551).
     The parts shown and hidden here are Alpine's, so wire:ignore.self keeps a refresh from resetting them. --}}
<div x-data="{ open: location.hash === '#request', get pick() { return typeof sel !== 'undefined' && sel ? sel.sku : @js($sku) } }">
    <div class="buyrow" x-show="! open" wire:ignore.self><button class="btn hot" type="button" x-on:click="open = true; $nextTick(() => $refs.name.focus())">{{ __('special.product.button') }}</button></div>
    <form x-show="open" wire:ignore.self style="display:none;margin-block:8px" x-on:submit.prevent="$wire.send(pick)" novalidate>
        <div class="fields">
            <div>
                <label for="rp-name">{{ __('store.checkout.fields.name.label') }}</label>
                <input class="input" id="rp-name" x-ref="name" wire:model="name" maxlength="100" required autocomplete="name" aria-describedby="e-rp-name" @error('name') aria-invalid="true" @enderror>
                <span class="error" id="e-rp-name">@error('name'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="rp-phone">{{ __('store.checkout.fields.phone.label') }}</label>
                <input class="input" id="rp-phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" style="text-align:{{ \App\Support\Language::start() }}" wire:model="phone" maxlength="20" required placeholder="01XXXXXXXXX" aria-describedby="e-rp-phone" @error('phone') aria-invalid="true" @enderror>
                <span class="error" id="e-rp-phone">@error('phone'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="rp-city">{{ __('store.checkout.fields.city.label') }}</label>
                <select class="input" id="rp-city" wire:model="city" required aria-describedby="e-rp-city" @error('city') aria-invalid="true" @enderror>
                    <option value="">{{ __('store.checkout.choose_governorate') }}</option>
                    @foreach ($governorates as $g)
                        <option value="{{ $g->name }}">{{ \App\Support\Language::place($g->name) }}</option>
                    @endforeach
                </select>
                <span class="error" id="e-rp-city">@error('city'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="rp-qty">{{ __('special.product.qty') }}</label>
                <input class="input" id="rp-qty" type="text" inputmode="numeric" dir="ltr" style="text-align:{{ \App\Support\Language::start() }}" wire:model="qty" maxlength="3" required aria-describedby="e-rp-qty" @error('qty') aria-invalid="true" @enderror>
                <span class="error" id="e-rp-qty">@error('qty'){{ $message }}@enderror</span>
            </div>
        </div>
        <p class="error" role="alert">@error('send'){{ $message }}@enderror</p>
        <div class="co-acts" style="margin-block-start:12px"><button class="btn hot" type="submit" wire:loading.attr="disabled">{{ __('special.send') }}</button></div>
    </form>
    <p class="small muted" style="margin:8px 0 0">{{ __('special.product.hint', ['percent' => $percent]) }}</p>
</div>
