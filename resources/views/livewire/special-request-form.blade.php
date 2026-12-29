{{-- The form of "order from the Gulf" (docs/15-pre-launch.md, part 58, D-545). --}}
<form id="coform" wire:submit="send" novalidate style="margin-block-start:24px">
    <div class="fields">
        <div class="full">
            <label for="r-item">{{ __('special.item') }}</label>
            <textarea class="input" id="r-item" rows="3" wire:model="item" maxlength="{{ \App\Livewire\SpecialRequestForm::ITEM_MAX }}" required aria-describedby="h-item e-item" @error('item') aria-invalid="true" @enderror></textarea>
            <small class="muted" id="h-item" style="display:block">{{ __('special.item_hint') }}</small>
            <span class="error" id="e-item">@error('item'){{ $message }}@enderror</span>
        </div>
        <div class="full">
            <label for="r-photo">{{ __('special.photo') }} <span class="muted">{{ __('special.optional') }}</span></label>
            @if ($photo)
                <p style="display:flex;flex-wrap:wrap;gap:4px 12px;margin:0">{{ __('special.photo_ready') }} <button class="link" type="button" wire:click="removePhoto">{{ __('special.photo_remove') }}</button></p>
            @else
                <input class="input" id="r-photo" type="file" accept="image/jpeg,image/png,image/webp" wire:model="photo" aria-describedby="h-photo e-photo" @error('photo') aria-invalid="true" @enderror>
                <small class="muted" id="h-photo" style="display:block"><span wire:loading.remove wire:target="photo">{{ __('special.photo_hint') }}</span><span wire:loading wire:target="photo" role="status">{{ __('special.photo_wait') }}</span></small>
            @endif
            <span class="error" id="e-photo" role="alert">@error('photo'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="r-name">{{ __('store.checkout.fields.name.label') }}</label>
            <input class="input" id="r-name" wire:model="name" maxlength="100" required autocomplete="name" aria-describedby="e-name" @error('name') aria-invalid="true" @enderror>
            <span class="error" id="e-name">@error('name'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="r-phone">{{ __('store.checkout.fields.phone.label') }}</label>
            <input class="input" id="r-phone" type="tel" inputmode="tel" autocomplete="tel" dir="ltr" style="text-align:{{ \App\Support\Language::start() }}" wire:model="phone" maxlength="20" required placeholder="01XXXXXXXXX" aria-describedby="e-phone" @error('phone') aria-invalid="true" @enderror>
            <span class="error" id="e-phone">@error('phone'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="r-city">{{ __('store.checkout.fields.city.label') }}</label>
            <select class="input" id="r-city" wire:model="city" required aria-describedby="e-city" @error('city') aria-invalid="true" @enderror>
                <option value="">{{ __('store.checkout.choose_governorate') }}</option>
                @foreach ($governorates as $g)
                    <option value="{{ $g->name }}">{{ \App\Support\Language::place($g->name) }}</option>
                @endforeach
            </select>
            <span class="error" id="e-city">@error('city'){{ $message }}@enderror</span>
        </div>
        <div>
            <label for="r-budget">{{ __('special.budget') }} <span class="muted">{{ __('special.optional') }}</span></label>
            <input class="input" id="r-budget" inputmode="decimal" dir="ltr" style="text-align:{{ \App\Support\Language::start() }}" wire:model="budget" maxlength="15" aria-describedby="e-budget" @error('budget') aria-invalid="true" @enderror>
            <span class="error" id="e-budget">@error('budget'){{ $message }}@enderror</span>
        </div>
    </div>
    <p class="error" role="alert">@error('send'){{ $message }}@enderror</p>
    <div class="co-acts">
        <button class="btn" type="submit" wire:loading.attr="disabled" wire:target="send, photo">{{ __('special.send') }}</button>
    </div>
</form>
