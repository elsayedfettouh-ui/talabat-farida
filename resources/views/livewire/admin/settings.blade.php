<div>
    <h1 tabindex="-1">{{ __('admin.settings.title') }}</h1>
    <form wire:submit="save" novalidate data-edit>
        <section class="pbox">
            <h2>{{ __('admin.settings.store') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-currency">{{ __('admin.settings.currency') }}</label>
                    <select class="input" id="s-currency" wire:model="currency" aria-describedby="h-currency e-currency" @error('currency') aria-invalid="true" @enderror>
                        @foreach ($currencies as $code => [$name, $symbol])
                            <option value="{{ $code }}">{{ $name }} ({{ $symbol }})</option>
                        @endforeach
                    </select>
                    <small class="muted" id="h-currency">{{ __('admin.settings.currency_hint') }}</small>
                    <span class="error" id="e-currency">@error('currency'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="s-tax">{{ __('admin.settings.tax_rate') }}</label>
                    <input class="input num" id="s-tax" type="text" inputmode="decimal" dir="ltr" wire:model="tax_rate" aria-describedby="h-tax e-tax" @error('tax_rate') aria-invalid="true" @enderror>
                    <small class="muted" id="h-tax">{{ __('admin.settings.tax_rate_hint') }}</small>
                    <span class="error" id="e-tax">@error('tax_rate'){{ $message }}@enderror</span>
                </div>
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.commission') }}</h2>
            <p class="muted small">{{ __('admin.settings.commission_hint') }}</p>
            <div class="pgrid">
                <div>
                    <label for="s-ctype">{{ __('admin.commission_type') }}</label>
                    <select class="input" id="s-ctype" wire:model.live="commission_type">
                        <option value="">{{ __('admin.settings.commission_none') }}</option>
                        @foreach (__('admin.commission_types') as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="error">@error('commission_type'){{ $message }}@enderror</span>
                </div>
                @if ($commission_type !== '')
                    <div>
                        <label for="s-cvalue">{{ __('admin.commission_value') }}</label>
                        <input class="input num" id="s-cvalue" type="text" inputmode="decimal" dir="ltr" wire:model="commission_value" @error('commission_value') aria-invalid="true" @enderror>
                        <span class="error">@error('commission_value'){{ $message }}@enderror</span>
                    </div>
                @endif
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.shipping') }}</h2>
            <p class="muted small">{{ __('admin.settings.shipping_hint') }} <a class="link" href="{{ route('admin.shipping') }}" wire:navigate>{{ __('admin.shipping.title') }}</a></p>
            <div class="pgrid">
                <div>
                    <label for="s-shipto">{{ __('admin.settings.shipping_fee_to') }}</label>
                    <select class="input" id="s-shipto" wire:model="shipping_fee_to" aria-describedby="h-shipto">
                        @foreach (__('admin.settings.shipping_to') as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="muted" id="h-shipto">{{ __('admin.settings.shipping_fee_to_hint') }}</small>
                    <span class="error">@error('shipping_fee_to'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="s-carrier">{{ __('admin.settings.shipping_carrier') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <input class="input" id="s-carrier" type="text" maxlength="100" wire:model="shipping_carrier" aria-describedby="h-carrier" @error('shipping_carrier') aria-invalid="true" @enderror>
                    <small class="muted" id="h-carrier">{{ __('admin.settings.shipping_carrier_hint') }}</small>
                    <span class="error">@error('shipping_carrier'){{ $message }}@enderror</span>
                </div>
                {{-- Free shipping above an amount (docs/15-pre-launch.md, part 23.2, D-423): empty turns it off. --}}
                <div>
                    <label for="s-free">{{ __('admin.settings.free_shipping_from', ['currency' => \App\Support\Currency::symbol()]) }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <input class="input" id="s-free" type="text" inputmode="decimal" dir="ltr" wire:model="free_shipping_from" aria-describedby="h-free e-free" @error('free_shipping_from') aria-invalid="true" @enderror>
                    <small class="muted" id="h-free">{{ __('admin.settings.free_shipping_hint') }}</small>
                    <span class="error" id="e-free">@error('free_shipping_from'){{ $message }}@enderror</span>
                </div>
                {{-- Shipping by weight and the limits on the merchants' prices (docs/14-egypt.md, part 5.1, D-510, D-512). --}}
                @foreach (['shipping_base_kg' => false, 'shipping_max_fee' => true, 'shipping_max_extra_kg_fee' => true] as $field => $optional)
                    <div>
                        <label for="s-{{ $field }}">{{ __('admin.settings.'.$field) }} @if ($optional)<span class="muted">{{ __('admin.optional') }}</span>@endif</label>
                        <input class="input" id="s-{{ $field }}" type="text" inputmode="decimal" dir="ltr" wire:model="{{ $field }}" aria-describedby="h-{{ $field }} e-{{ $field }}" @error($field) aria-invalid="true" @enderror>
                        <small class="muted" id="h-{{ $field }}">{{ __('admin.settings.'.$field.'_hint') }}</small>
                        <span class="error" id="e-{{ $field }}">@error($field){{ $message }}@enderror</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.contact') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-cemail">{{ __('admin.settings.contact_email') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <input class="input" id="s-cemail" type="email" dir="ltr" maxlength="191" wire:model="contact_email" aria-describedby="h-cemail" @error('contact_email') aria-invalid="true" @enderror>
                    <small class="muted" id="h-cemail">{{ __('admin.settings.contact_email_hint') }}</small>
                    <span class="error">@error('contact_email'){{ $message }}@enderror</span>
                </div>
                @foreach (['contact_phone' => 's-cphone', 'contact_whatsapp' => 's-cwa'] as $field => $id)
                    <div>
                        <label for="{{ $id }}">{{ __('admin.settings.'.$field) }} <span class="muted">{{ __('admin.optional') }}</span></label>
                        <input class="input num" id="{{ $id }}" type="tel" inputmode="tel" dir="ltr" maxlength="20" wire:model="{{ $field }}" aria-describedby="h-{{ $id }}" @error($field) aria-invalid="true" @enderror>
                        <small class="muted" id="h-{{ $id }}">{{ __('admin.settings.'.$field.'_hint') }}</small>
                        <span class="error">@error($field){{ $message }}@enderror</span>
                    </div>
                @endforeach
                {{-- The store's accounts in the footer (docs/15-pre-launch.md, part 16.7). --}}
                @foreach (['social_facebook' => 's-fb', 'social_instagram' => 's-ig', 'social_tiktok' => 's-tt'] as $field => $id)
                    <div>
                        <label for="{{ $id }}">{{ __('admin.settings.'.$field) }} <span class="muted">{{ __('admin.optional') }}</span></label>
                        <input class="input" id="{{ $id }}" type="url" dir="ltr" maxlength="255" wire:model="{{ $field }}" aria-describedby="h-{{ $id }}" @error($field) aria-invalid="true" @enderror>
                        <small class="muted" id="h-{{ $id }}">{{ __('admin.settings.social_hint') }}</small>
                        <span class="error">@error($field){{ $message }}@enderror</span>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- An email to the store on every new order (docs/14-egypt.md, part 4, D-520): empty turns it off. --}}
        <section class="pbox">
            <h2>{{ __('admin.settings.order_alerts') }}</h2>
            <label for="s-alerts">{{ __('admin.settings.order_alert_emails') }} <span class="muted">{{ __('admin.optional') }}</span></label>
            <input class="input" id="s-alerts" type="text" inputmode="email" dir="ltr" maxlength="1000" autocapitalize="none" spellcheck="false" wire:model="order_alert_emails" aria-describedby="h-alerts e-alerts" @error('order_alert_emails') aria-invalid="true" @enderror>
            <small class="muted" id="h-alerts">{{ __('admin.settings.order_alert_emails_hint') }}</small>
            <span class="error" id="e-alerts">@error('order_alert_emails'){{ $message }}@enderror</span>
        </section>

        {{-- Traffic measurement (docs/15-pre-launch.md, part 22.2, D-402): an empty field turns the tool off. --}}
        <section class="pbox">
            <h2>{{ __('admin.settings.tracking') }}</h2>
            <p class="small muted">{{ __('admin.settings.tracking_hint') }}</p>
            <div class="pgrid">
                <div>
                    <label for="s-meta">{{ __('admin.settings.meta_pixel') }}</label>
                    <input class="input" id="s-meta" type="text" inputmode="numeric" dir="ltr" maxlength="20" wire:model="meta_pixel_id" aria-describedby="h-meta e-meta" @error('meta_pixel_id') aria-invalid="true" @enderror>
                    <small class="muted" id="h-meta">{{ __('admin.settings.meta_pixel_hint') }}</small>
                    <span class="error" id="e-meta">@error('meta_pixel_id'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="s-ga">{{ __('admin.settings.ga4') }}</label>
                    <input class="input" id="s-ga" type="text" dir="ltr" maxlength="22" spellcheck="false" wire:model="ga4_id" aria-describedby="h-ga e-ga" @error('ga4_id') aria-invalid="true" @enderror>
                    <small class="muted" id="h-ga">{{ __('admin.settings.ga4_hint') }}</small>
                    <span class="error" id="e-ga">@error('ga4_id'){{ $message }}@enderror</span>
                </div>
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.stock') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-low">{{ __('admin.settings.low_stock') }}</label>
                    <input class="input" id="s-low" type="text" inputmode="numeric" dir="ltr" wire:model="low_stock_threshold" aria-describedby="h-low e-low" @error('low_stock_threshold') aria-invalid="true" @enderror>
                    <small class="muted" id="h-low">{{ __('admin.settings.low_stock_hint') }}</small>
                    <span class="error" id="e-low">@error('low_stock_threshold'){{ $message }}@enderror</span>
                </div>
            </div>
        </section>

        {{-- "Order from the Gulf" (docs/15-pre-launch.md, part 58, D-547, D-549). --}}
        <section class="pbox">
            <h2>{{ __('special.admin.settings') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-percent">{{ __('special.admin.percent') }}</label>
                    <input class="input" id="s-percent" type="text" inputmode="numeric" dir="ltr" maxlength="4" wire:model="special_deposit_percent" aria-describedby="h-percent e-percent" @error('special_deposit_percent') aria-invalid="true" @enderror>
                    <small class="muted" id="h-percent">{{ __('special.admin.percent_hint') }}</small>
                    <span class="error" id="e-percent">@error('special_deposit_percent'){{ $message }}@enderror</span>
                </div>
                <div>
                    <label for="s-days">{{ __('special.admin.days') }}</label>
                    <input class="input" id="s-days" type="text" maxlength="50" wire:model="special_days" aria-describedby="h-days e-days" @error('special_days') aria-invalid="true" @enderror>
                    <small class="muted" id="h-days">{{ __('special.admin.days_hint') }}</small>
                    <span class="error" id="e-days">@error('special_days'){{ $message }}@enderror</span>
                </div>
            </div>
            {{-- What goes back when the buyer cancels after the deposit (part 58.10, D-557). --}}
            <h3 style="margin-block:20px 4px;font-size:16px">{{ __('special.admin.refund_settings') }}</h3>
            <p class="muted small" style="margin:0 0 12px">{{ __('special.admin.refund_settings_hint') }}</p>
            <div class="pgrid">
                @foreach (\App\Orders\SpecialRefund::KEYS as $key)
                    <div>
                        <label for="s-{{ $key }}">{{ __('special.admin.'.$key) }}</label>
                        <input class="input" id="s-{{ $key }}" type="text" inputmode="numeric" dir="ltr" maxlength="4" wire:model="{{ $key }}" aria-describedby="h-{{ $key }} e-{{ $key }}" @error($key) aria-invalid="true" @enderror>
                        <small class="muted" id="h-{{ $key }}">{{ __('special.admin.'.$key.'_hint') }}</small>
                        <span class="error" id="e-{{ $key }}">@error($key){{ $message }}@enderror</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="pbox">
            <h2>{{ __('admin.settings.owner') }}</h2>
            <div class="pgrid">
                <div>
                    <label for="s-vat">{{ __('admin.settings.owner_vat') }}</label>
                    <input class="input num" id="s-vat" type="text" inputmode="numeric" dir="ltr" maxlength="9" wire:model="vat_number" aria-describedby="h-vat" @error('vat_number') aria-invalid="true" @enderror>
                    <small class="muted" id="h-vat">{{ __('admin.settings.owner_vat_hint') }}</small>
                    <span class="error">@error('vat_number'){{ $message }}@enderror</span>
                </div>
                <label class="check full"><input type="checkbox" wire:model="tax_enabled"> {{ __('admin.settings.owner_tax') }}</label>
            </div>
        </section>

        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
            <x-form-discard />
        </div>
    </form>

    {{-- Saved on its own, outside the settings form (docs/15-pre-launch.md, part 16.5). --}}
    <section class="pbox share-box">
        <h2>{{ __('admin.settings.share') }}</h2>
        <p class="muted" id="h-share">{{ __('admin.settings.share_hint') }}</p>
        <figure>
            <img src="{{ $shareUpload && ! $errors->has('shareUpload') ? $shareUpload->temporaryUrl() : $share['url'] }}" alt="{{ __('admin.settings.share_current') }}" width="600" height="315">
        </figure>
        <div>
            <label for="s-share">{{ __('admin.settings.share_image') }}</label>
            <input class="input" id="s-share" type="file" accept="image/jpeg,image/png,image/webp" wire:model="shareUpload" aria-describedby="h-share e-share" @error('shareUpload') aria-invalid="true" @enderror>
            <span class="error" id="e-share" role="alert">@error('shareUpload'){{ $message }}@enderror</span>
        </div>
        <div class="pactions">
            <button class="btn" type="button" wire:click="saveShareImage" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled" @disabled(! $shareUpload)>{{ __('admin.settings.share_save') }}</button>
            @if ($shareCustom)
                <button class="btn line" type="button" wire:click="resetShareImage" data-confirm="{{ __('admin.settings.share_reset_confirm') }}">{{ __('admin.settings.share_reset') }}</button>
            @endif
        </div>
    </section>
</div>
