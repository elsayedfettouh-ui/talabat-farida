{{-- Add a staff account or change it (docs/08-admin.md, part 6.1, D-509). $account: the saved one, or null. --}}
<div>
    <x-panel-back :href="route('admin.staff')" :to="__('admin.staff.title')" />
    <div class="phead">
        <h1 tabindex="-1">{{ $account ? $account->name : __('admin.staff.new') }}</h1>
        @if ($account)
            <span class="pbadge {{ $account->suspended_at ? 'suspended' : 'approved' }}">{{ __('admin.staff.status.'.($account->suspended_at ? 'suspended' : 'active')) }}</span>
        @endif
    </div>

    <form class="pbox" wire:submit="save" novalidate data-edit>
        <div class="pgrid">
            <div>
                <label for="st-name">{{ __('admin.staff.name') }}</label>
                <input class="input" id="st-name" type="text" maxlength="100" wire:model="name" @error('name') aria-invalid="true" @enderror aria-describedby="e-st-name">
                <span class="error" id="e-st-name">@error('name'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="st-email">{{ __('admin.staff.email') }}</label>
                <input class="input" id="st-email" type="email" dir="ltr" autocomplete="off" wire:model="email" @error('email') aria-invalid="true" @enderror aria-describedby="e-st-email">
                <span class="error" id="e-st-email">@error('email'){{ $message }}@enderror</span>
            </div>
            @unless ($account)
                <div>
                    <label for="st-password">{{ __('admin.staff.first_password') }}</label>
                    <input class="input" id="st-password" type="password" dir="ltr" autocomplete="new-password" wire:model="password" @error('password') aria-invalid="true" @enderror aria-describedby="h-st-password e-st-password">
                    <small class="muted" id="h-st-password">{{ __('admin.staff.first_password_hint') }}</small>
                    <span class="error" id="e-st-password">@error('password'){{ $message }}@enderror</span>
                </div>
            @endunless
        </div>

        <fieldset class="pchecks">
            <legend>{{ __('admin.staff.permissions') }}</legend>
            @foreach ($permissionList as $p)
                <label class="check"><input type="checkbox" value="{{ $p->value }}" wire:model="permissions" aria-describedby="h-p-{{ $p->value }}"> {{ __('admin.staff.areas.'.$p->value) }}</label>
                <small class="muted" id="h-p-{{ $p->value }}">{{ __('admin.staff.area_hints.'.$p->value) }}</small>
            @endforeach
            <p class="note">{{ __('admin.staff.permissions_hint') }}</p>
            <span class="error">@error('permissions'){{ $message }}@enderror</span>
        </fieldset>

        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ $account ? __('confirm.save') : __('confirm.staff_add') }}" wire:loading.attr="disabled">{{ $account ? __('admin.save') : __('admin.staff.add') }}</button>
            <x-form-discard />
            @if ($account?->suspended_at)
                <button class="btn line" type="button" wire:click="reactivate" data-confirm="{{ __('admin.staff.reactivate_confirm', ['name' => $account->name]) }}" wire:loading.attr="disabled">{{ __('admin.staff.reactivate') }}</button>
            @elseif ($account)
                <button class="btn line danger" type="button" wire:click="suspend" data-confirm-danger data-confirm-yes="{{ __('admin.staff.suspend') }}" data-confirm="{{ __('admin.staff.suspend_confirm', ['name' => $account->name]) }}" wire:loading.attr="disabled">{{ __('admin.staff.suspend') }}</button>
            @endif
        </div>
    </form>

    @if ($account)
        <form class="pbox" wire:submit="resetPassword" novalidate>
            <h2>{{ __('admin.staff.reset') }}</h2>
            <p class="muted small">{{ __('admin.staff.reset_hint') }}</p>
            <label for="st-new">{{ __('admin.staff.new_password') }}</label>
            <input class="input" id="st-new" type="password" dir="ltr" autocomplete="new-password" wire:model="new_password" @error('new_password') aria-invalid="true" @enderror aria-describedby="e-st-new">
            <span class="error" id="e-st-new">@error('new_password'){{ $message }}@enderror</span>
            <div class="pactions">
                <button class="btn line" type="submit" data-confirm="{{ __('confirm.staff_reset') }}" wire:loading.attr="disabled">{{ __('admin.staff.reset') }}</button>
            </div>
        </form>
    @endif
</div>
