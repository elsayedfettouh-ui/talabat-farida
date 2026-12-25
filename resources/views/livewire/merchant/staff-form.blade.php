<div>
    <x-panel-back :href="route('merchant.staff')" :to="__('merchant.staff.title')" />
    <h1 tabindex="-1">{{ $staffId ? $name : __('merchant.staff.new') }}</h1>

    <form class="pbox" wire:submit="save" novalidate data-edit>
        <div class="pgrid">
            <div>
                <label for="st-name">{{ __('merchant.staff.name') }}</label>
                <input class="input" id="st-name" type="text" maxlength="100" wire:model="name" @error('name') aria-invalid="true" @enderror aria-describedby="e-st-name">
                <span class="error" id="e-st-name">@error('name'){{ $message }}@enderror</span>
            </div>
            @if ($staffId)
                <div>
                    <span class="label">{{ __('merchant.staff.email') }} / {{ __('merchant.staff.phone') }}</span>
                    <p><bdi>{{ $email }}</bdi> — <bdi class="num">{{ $phone }}</bdi></p>
                    <small class="muted">{{ __('merchant.staff.login_hint') }}</small>
                </div>
            @else
                <div>
                    <label for="st-email">{{ __('merchant.staff.email') }}</label>
                    <input class="input" id="st-email" type="email" dir="ltr" wire:model="email" @error('email') aria-invalid="true" @enderror aria-describedby="e-st-email">
                    <span class="error" id="e-st-email">@error('email'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="st-phone">{{ __('merchant.staff.phone') }}</label>
                    <input class="input num" id="st-phone" type="tel" dir="ltr" wire:model="phone" @error('phone') aria-invalid="true" @enderror aria-describedby="e-st-phone">
                    <span class="error" id="e-st-phone">@error('phone'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="st-password">{{ __('merchant.staff.first_password') }}</label>
                    <input class="input" id="st-password" type="password" dir="ltr" autocomplete="new-password" wire:model="password" @error('password') aria-invalid="true" @enderror aria-describedby="h-st-password e-st-password">
                    <small class="muted" id="h-st-password">{{ __('merchant.staff.first_password_hint') }}</small>
                    <span class="error" id="e-st-password">@error('password'){{ $message }}@enderror</span>
                </div>
            @endif
        </div>

        <fieldset class="pchecks">
            <legend>{{ __('merchant.staff.permissions') }}</legend>
            @foreach ($permissionList as $p)
                <label class="check"><input type="checkbox" value="{{ $p->value }}" wire:model="permissions"> {{ __('admin.permissions.'.$p->value) }}</label>
            @endforeach
            <small class="muted">{{ __('merchant.staff.permissions_hint') }}</small>
            <span class="error">@error('permissions'){{ $message }}@enderror</span>
        </fieldset>

        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ $staffId ? __('confirm.save') : __('confirm.staff_add') }}" wire:loading.attr="disabled">{{ $staffId ? __('admin.save') : __('merchant.staff.add') }}</button>
            <x-form-discard />
        </div>
    </form>

    @if ($staffId)
        <form class="pbox" wire:submit="resetPassword" novalidate>
            <h2>{{ __('merchant.staff.reset') }}</h2>
            <p class="muted small">{{ __('merchant.staff.reset_hint') }}</p>
            <label for="st-new">{{ __('merchant.staff.new_password') }}</label>
            <input class="input" id="st-new" type="password" dir="ltr" autocomplete="new-password" wire:model="new_password" @error('new_password') aria-invalid="true" @enderror aria-describedby="e-st-new">
            <span class="error" id="e-st-new">@error('new_password'){{ $message }}@enderror</span>
            <div class="pactions">
                <button class="btn line" type="submit" data-confirm="{{ __('confirm.staff_reset') }}" wire:loading.attr="disabled">{{ __('merchant.staff.reset') }}</button>
            </div>
        </form>
    @endif
</div>
