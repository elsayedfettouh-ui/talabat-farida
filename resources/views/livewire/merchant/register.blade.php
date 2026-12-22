<div class="auth wide">
    <h1 tabindex="-1">{{ __($resubmit ? 'panel.merchant.resubmit_title' : 'panel.merchant.register_title') }}</h1>
    @unless ($resubmit)
        <ol class="psteps">
            @foreach ($steps as $key => $label)
                <li @if ($key === $step) aria-current="step" @endif>{{ $loop->iteration }}. {{ $label }}</li>
            @endforeach
        </ol>
    @endunless

    {{-- Google confirms the email, so the code and the password are skipped (docs/15-pre-launch.md, part 43). --}}
    @if ($step === 'data' && ! $resubmit)
        @if ($googleId !== '')
            <div class="note">
                <p>{{ __('panel.merchant.google_using') }} <bdi>{{ $email }}</bdi></p>
                <p>{{ __('panel.merchant.google_note') }}</p>
                <div class="alt"><button type="button" wire:click="withoutGoogle">{{ __('panel.merchant.google_other') }}</button></div>
            </div>
        @elseif ($google)
            <form method="get" action="{{ route('auth.google') }}">
                <input type="hidden" name="as" value="merchant">
                <input type="hidden" name="remember" value="1">
                <x-google-button>{{ __('panel.merchant.google') }}</x-google-button>
            </form>
            <p class="muted">{{ __('panel.merchant.google_or') }}</p>
        @endif
    @endif

    @if ($step === 'data')
        <form id="coform" wire:submit="next" novalidate>
            <div class="pgrid">
                @foreach (['trade_name' => 'text', 'contact_name' => 'text', 'phone' => 'tel', 'email' => 'email', 'cr_number' => 'text', 'iban' => 'text', 'city' => 'text', 'vat_number' => 'text'] as $field => $type)
                    @php($locked = ($resubmit && in_array($field, ['phone', 'email'], true)) || ($googleId !== '' && $field === 'email'))
                    <div>
                        <label for="r-{{ $field }}">{{ __('validation.attributes.'.$field) }}</label>
                        @if ($field === 'city')
                            <select class="input" id="r-city" wire:model="city" aria-describedby="e-city" @error('city') aria-invalid="true" @enderror>
                                <option value="">{{ __('store.checkout.choose_governorate') }}</option>
                                @foreach ($governorates as $g)
                                    <option value="{{ $g }}">{{ $g }}</option>
                                @endforeach
                            </select>
                        @else
                        <input class="input" id="r-{{ $field }}" type="{{ $type }}" wire:model="{{ $field }}" @if ($locked) disabled @endif
                            @if (in_array($field, ['phone', 'email', 'iban', 'cr_number', 'vat_number'], true)) dir="ltr" style="text-align:right" @endif
                            @if ($field === 'iban') placeholder="EG380019000500000000263180002" @endif
                            aria-describedby="e-{{ $field }}" @error($field) aria-invalid="true" @enderror>
                        @endif
                        @if ($field === 'iban')<small class="muted">{{ __('panel.merchant.iban_hint') }}</small>@endif
                        <span class="error" id="e-{{ $field }}">@error($field){{ $message }}@enderror</span>
                    </div>
                @endforeach
                <div class="full">
                    <label class="check"><input type="checkbox" wire:model="tax_enabled"> {{ __('panel.merchant.tax_enabled') }}</label>
                    <small class="muted">{{ __('panel.merchant.tax_hint') }}</small>
                </div>
                @if ($resubmit)
                    <p class="note full">{{ __('panel.merchant.locked') }}</p>
                @elseif ($googleId === '')
                    <div>
                        <label for="r-password">{{ __('panel.password') }}</label>
                        <input class="input" id="r-password" type="password" wire:model="password" autocomplete="new-password" aria-describedby="e-password h-password" @error('password') aria-invalid="true" @enderror>
                        <small class="muted" id="h-password">{{ __('panel.password_hint') }}</small>
                        <span class="error" id="e-password">@error('password'){{ $message }}@enderror</span>
                    </div>
                    <div>
                        <label for="r-password2">{{ __('panel.password_confirm') }}</label>
                        <input class="input" id="r-password2" type="password" wire:model="password_confirmation" autocomplete="new-password">
                    </div>
                @endif
            </div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('panel.merchant.next') }}</button>
        </form>
    @elseif ($step === 'email')
        <form id="coform" wire:submit="verify" novalidate>
            <p class="muted">{{ __('panel.merchant.code_sent') }} <bdi>{{ $email }}</bdi></p>
            <div>
                <label for="r-code">{{ __('merchant.code.label') }}</label>
                <input class="input otp num" id="r-code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="4" dir="ltr" aria-describedby="e-code" @error('code') aria-invalid="true" @enderror>
                <span class="error" id="e-code">@error('code'){{ $message }}@enderror</span>
            </div>
            @if (app()->isLocal() && config('mail.default') === 'log')
                <p class="note">{{ __('merchant.code.preview_hint') }}</p>
            @endif
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __('merchant.code.verify') }}</button>
            <div class="alt">
                <button type="button" wire:click="back">{{ __('panel.merchant.back') }}</button>
                <button type="button" wire:click="resend">{{ __('merchant.code.resend') }}</button>
            </div>
        </form>
    @else
        <form id="coform" wire:submit="submit" novalidate>
            <p class="note">{{ __('panel.merchant.files_hint') }}</p>
            @foreach (\App\Enums\DocumentType::cases() as $type)
                @continue($type === \App\Enums\DocumentType::Vat && ! $tax_enabled)
                @php($key = 'files.'.$type->value)
                <div class="pfile">
                    <label for="f-{{ $type->value }}">{{ __('validation.attributes.'.$key) }} @if ($type === \App\Enums\DocumentType::Extra)<span class="muted">{{ __('panel.merchant.file_optional') }}</span>@endif</label>
                    <input class="input" id="f-{{ $type->value }}" type="file" accept="application/pdf,.pdf" wire:model="{{ $key }}" aria-describedby="e-{{ $type->value }}" @error($key) aria-invalid="true" @enderror>
                    @if ($current->has($type->value))
                        <small>{{ __('panel.merchant.file_current') }} {{ $current[$type->value]->original_name }}</small>
                    @endif
                    <span class="error" id="e-{{ $type->value }}">@error($key){{ $message }}@enderror</span>
                </div>
            @endforeach
            {{-- docs/15-pre-launch.md, part 10.3: the terms open in a new tab so this form keeps its files. --}}
            <div class="pfile">
                <label class="check"><input type="checkbox" wire:model="terms" aria-describedby="e-terms" @error('terms') aria-invalid="true" @enderror> {!! __('terms.accept', ['link' => '<a class="link" href="'.e(route('merchant.terms')).'" target="_blank" rel="noopener">'.e(__('terms.accept_link')).'</a>']) !!}</label>
                <span class="error" id="e-terms">@error('terms'){{ $message }}@enderror</span>
            </div>
            <button class="btn" type="submit" wire:loading.attr="disabled">{{ __($resubmit ? 'panel.merchant.resubmit' : 'panel.merchant.submit') }}</button>
            <div class="alt"><button type="button" wire:click="back">{{ __('panel.merchant.back') }}</button></div>
        </form>
    @endif

    @unless ($resubmit)
        <p class="links" style="margin-block-start:var(--s4)">
            <span>{{ __('panel.merchant.have_account') }} <a href="{{ route('login') }}">{{ __('panel.merchant.login_link') }}</a></span>
        </p>
    @endunless
</div>
