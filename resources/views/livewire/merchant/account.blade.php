<div>
    <h1 tabindex="-1">{{ __('merchant.account.title') }}</h1>
    <p class="note">{{ __('merchant.account.note') }}</p>

    <form class="pbox" wire:submit="save" novalidate data-edit>
        <div class="pgrid">
            <div>
                <label for="a-name">{{ __('merchant.staff.name') }}</label>
                <input class="input" id="a-name" type="text" maxlength="100" wire:model="name" @error('name') aria-invalid="true" @enderror aria-describedby="e-a-name">
                <span class="error" id="e-a-name">@error('name'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="a-phone">{{ __('merchant.staff.phone') }}</label>
                <input class="input num" id="a-phone" type="tel" inputmode="tel" dir="ltr" maxlength="20" wire:model="phone" @error('phone') aria-invalid="true" @enderror aria-describedby="e-a-phone">
                <span class="error" id="e-a-phone">@error('phone'){{ $message }}@enderror</span>
            </div>
        </div>
        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
            <x-form-discard />
        </div>
    </form>

    {{-- The sign-in email changes after a code sent to the new one (docs/14-egypt.md, part 3). --}}
    <section class="pbox">
        <h2>{{ __('merchant.staff.email') }}</h2>
        <p>{{ __('merchant.account.current_email') }} <bdi>{{ $user->email }}</bdi></p>
        @if ($pending === '')
            <form wire:submit="sendCode" novalidate>
                <label for="a-email">{{ __('merchant.account.new_email') }}</label>
                <input class="input" id="a-email" type="email" dir="ltr" maxlength="191" wire:model="new_email" @error('new_email') aria-invalid="true" @enderror aria-describedby="e-a-email">
                <span class="error" id="e-a-email">@error('new_email'){{ $message }}@enderror</span>
                <div class="pactions">
                    <button class="btn line" type="submit" wire:loading.attr="disabled">{{ __('merchant.account.send_code') }}</button>
                </div>
            </form>
        @else
            <form wire:submit="confirmEmail" novalidate>
                <p class="note">{{ __('merchant.account.code_hint', ['email' => $pending]) }}</p>
                <label for="a-code">{{ __('merchant.code.label') }}</label>
                <input class="input num" id="a-code" type="text" inputmode="numeric" dir="ltr" maxlength="4" autocomplete="one-time-code" wire:model="code" @error('code') aria-invalid="true" @enderror aria-describedby="e-a-code">
                <span class="error" id="e-a-code">@error('code'){{ $message }}@enderror</span>
                <div class="pactions">
                    <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('merchant.account.confirm') }}</button>
                    <button class="btn line" type="button" wire:click="cancelEmail">{{ __('admin.cancel') }}</button>
                </div>
            </form>
        @endif
    </section>

    <section class="pbox">
        <h2>{{ __('merchant.account.password') }}</h2>
        <a class="btn line" href="{{ route('merchant.password') }}">{{ __('panel.merchant.password_title') }}</a>
    </section>
</div>
