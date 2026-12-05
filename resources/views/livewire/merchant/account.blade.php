<div>
    <h1 tabindex="-1">{{ __('merchant.account.title') }}</h1>
    <p class="note">{{ __('merchant.account.note') }}</p>

    <form class="pbox" wire:submit="save" novalidate>
        <div class="pgrid">
            <div>
                <label for="a-name">{{ __('merchant.staff.name') }}</label>
                <input class="input" id="a-name" type="text" maxlength="100" wire:model="name" @error('name') aria-invalid="true" @enderror aria-describedby="e-a-name">
                <span class="error" id="e-a-name">@error('name'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="a-email">{{ __('merchant.staff.email') }}</label>
                <input class="input" id="a-email" type="email" dir="ltr" wire:model="email" @error('email') aria-invalid="true" @enderror aria-describedby="e-a-email">
                <span class="error" id="e-a-email">@error('email'){{ $message }}@enderror</span>
            </div>
        </div>
        <div class="pactions">
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
        </div>
    </form>

    <section class="pbox">
        <h2>{{ __('merchant.staff.phone') }}</h2>
        <p>{{ __('merchant.account.current_phone') }} <bdi class="num">{{ $user->phone }}</bdi></p>
        @if ($pending === '')
            <form wire:submit="sendCode" novalidate>
                <label for="a-phone">{{ __('merchant.account.new_phone') }}</label>
                <input class="input num" id="a-phone" type="tel" dir="ltr" wire:model="new_phone" @error('new_phone') aria-invalid="true" @enderror aria-describedby="e-a-phone">
                <span class="error" id="e-a-phone">@error('new_phone'){{ $message }}@enderror</span>
                <div class="pactions">
                    <button class="btn line" type="submit" wire:loading.attr="disabled">{{ __('merchant.account.send_code') }}</button>
                </div>
            </form>
        @else
            <form wire:submit="confirmPhone" novalidate>
                <p class="note">{{ __('merchant.account.code_hint', ['phone' => $pending]) }}</p>
                <label for="a-code">{{ __('store.login.code') }}</label>
                <input class="input num" id="a-code" type="text" inputmode="numeric" dir="ltr" maxlength="4" autocomplete="one-time-code" wire:model="code" @error('code') aria-invalid="true" @enderror aria-describedby="e-a-code">
                <span class="error" id="e-a-code">@error('code'){{ $message }}@enderror</span>
                <div class="pactions">
                    <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('merchant.account.confirm') }}</button>
                    <button class="btn line" type="button" wire:click="cancelPhone">{{ __('admin.cancel') }}</button>
                </div>
            </form>
        @endif
    </section>

    <section class="pbox">
        <h2>{{ __('merchant.account.password') }}</h2>
        <a class="btn line" href="{{ route('merchant.password') }}">{{ __('panel.merchant.password_title') }}</a>
    </section>
</div>
