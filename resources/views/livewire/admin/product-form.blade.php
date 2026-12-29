@php
    // Where "back" goes: the merchant's product or list, the reviewed product, or the store's own list.
    [$back, $backTo] = match (true) {
        $forMerchant && $productId !== null => [route('merchant.products.show', $productId), null],
        $forMerchant => [route('merchant.products'), __('merchant.products.title')],
        $merchantProduct => [route('admin.products.show', $productId), null],
        default => [route('admin.store.products'), __('admin.store.title')],
    };
@endphp
<div>
    <x-panel-back :href="$back" :to="$backTo" />
    <h1 tabindex="-1">{{ $title }}</h1>
    @if ($forMerchant)
        {{-- What saving does for this status (docs/13-merchant.md, part 3.4). --}}
        <p class="note">{{ $status === \App\Enums\ProductStatus::Approved ? __('merchant.products.form_note_edit') : __('merchant.products.form_note_new') }}</p>
    @else
        <p class="note">{{ $merchantProduct ? __('admin.product.merchant_note') : __('admin.product.live_note') }}</p>
    @endif

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    <form wire:submit="save" novalidate class="pform" data-edit>
        <section class="pbox pgrid">
            <div class="full">
                <label for="f-name">{{ __('admin.product.name') }}</label>
                <input class="input" id="f-name" type="text" wire:model="name" maxlength="200" @error('name') aria-invalid="true" @enderror aria-describedby="e-name">
                <span class="error" id="e-name">@error('name'){{ $message }}@enderror</span>
            </div>
            <div class="full">
                <label for="f-desc">{{ __('admin.product.description') }}</label>
                <textarea class="input" id="f-desc" rows="5" wire:model="description" maxlength="5000" @error('description') aria-invalid="true" @enderror aria-describedby="e-desc"></textarea>
                <span class="error" id="e-desc">@error('description'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="f-cat">{{ __('admin.product.category') }}</label>
                <select class="input" id="f-cat" wire:model="category_id" @error('category_id') aria-invalid="true" @enderror aria-describedby="e-cat">
                    <option value="">{{ __('admin.product.choose') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                <span class="error" id="e-cat">@error('category_id'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="f-weight">{{ __('admin.product.weight') }}</label>
                <input class="input num" id="f-weight" type="text" inputmode="decimal" dir="ltr" wire:model="weight" @error('weight') aria-invalid="true" @enderror aria-describedby="h-weight e-weight">
                <small class="muted" id="h-weight">{{ __('admin.product.weight_hint') }}</small>
                <span class="error" id="e-weight">@error('weight'){{ $message }}@enderror</span>
            </div>
            {{-- The parcel's size: a big light product ships by it (docs/14-egypt.md, part 5.1, D-510). --}}
            <fieldset class="full pcommission">
                <legend>{{ __('admin.product.size') }} <span class="muted">{{ __('admin.optional') }}</span></legend>
                <div class="pgrid">
                    @foreach (['length', 'width', 'height'] as $side)
                        <div>
                            <label for="f-{{ $side }}">{{ __('admin.product.'.$side) }}</label>
                            <input class="input num" id="f-{{ $side }}" type="text" inputmode="numeric" dir="ltr" wire:model="{{ $side }}" @error($side) aria-invalid="true" @enderror aria-describedby="h-size e-{{ $side }}">
                            <span class="error" id="e-{{ $side }}">@error($side){{ $message }}@enderror</span>
                        </div>
                    @endforeach
                </div>
                <small class="muted" id="h-size">{{ __('admin.product.size_hint') }}</small>
            </fieldset>
            {{-- The super admin only (docs/15-pre-launch.md, parts 35 and 45, D-474, D-525). --}}
            @unless ($forMerchant)
                <div>
                    <label for="f-brand">{{ __('admin.product.brand') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <input class="input" id="f-brand" type="text" dir="auto" wire:model="brand" maxlength="{{ \App\Livewire\Admin\ProductForm::MAX_BRAND }}" @error('brand') aria-invalid="true" @enderror aria-describedby="h-brand e-brand">
                    <small class="muted" id="h-brand">{{ __('admin.product.brand_hint') }}</small>
                    <span class="error" id="e-brand">@error('brand'){{ $message }}@enderror</span>
                </div>
                @unless ($has_variants)
                    <div wire:key="market">
                        <label for="f-market">{{ __('admin.product.market_price') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                        <input class="input num" id="f-market" type="text" inputmode="decimal" dir="ltr" wire:model="market_price" @error('market_price') aria-invalid="true" @enderror aria-describedby="h-market e-market">
                        <small class="muted" id="h-market">{{ __('admin.product.market_price_hint') }}</small>
                        <span class="error" id="e-market">@error('market_price'){{ $message }}@enderror</span>
                    </div>
                @endunless
                <div>
                    <label class="check"><input type="checkbox" wire:model="from_gulf" aria-describedby="h-gulf"> {{ __('admin.product.from_gulf') }}</label>
                    <small class="muted" id="h-gulf">{{ __('admin.product.from_gulf_hint') }}</small>
                </div>
                {{-- Sold on request when it runs out: the store's own products only (docs/15-pre-launch.md, part 58.7, D-551). --}}
                @unless ($merchantProduct)
                    <div class="full">
                        <label class="check"><input type="checkbox" wire:model.live="on_request" aria-describedby="h-request"> {{ __('admin.product.on_request') }}</label>
                        <small class="muted" id="h-request" style="display:block">{{ __('admin.product.on_request_hint') }}</small>
                        @if ($on_request)
                            <div style="margin-block-start:8px;max-width:420px">
                                <label for="f-request-days">{{ __('admin.product.on_request_days') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                                <input class="input" id="f-request-days" type="text" wire:model="on_request_days" maxlength="50" placeholder="{{ \App\Orders\SpecialRequests::days() }}" @error('on_request_days') aria-invalid="true" @enderror aria-describedby="h-request-days e-request-days">
                                <small class="muted" id="h-request-days" style="display:block">{{ __('admin.product.on_request_days_hint', ['days' => \App\Orders\SpecialRequests::days()]) }}</small>
                                <span class="error" id="e-request-days">@error('on_request_days'){{ $message }}@enderror</span>
                            </div>
                        @endif
                    </div>
                @endunless
                {{-- The English pages' texts (docs/15-pre-launch.md, part 54, D-540). --}}
                <div class="full">
                    <label for="f-name-en">{{ __('admin.product.name_en') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <input class="input" id="f-name-en" type="text" dir="ltr" lang="en" wire:model="name_en" maxlength="200" @error('name_en') aria-invalid="true" @enderror aria-describedby="h-name-en e-name-en">
                    <small class="muted" id="h-name-en">{{ __('admin.product.english_hint') }}</small>
                    <span class="error" id="e-name-en">@error('name_en'){{ $message }}@enderror</span>
                </div>
                <div class="full">
                    <label for="f-desc-en">{{ __('admin.product.description_en') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                    <textarea class="input" id="f-desc-en" rows="5" dir="ltr" lang="en" wire:model="description_en" maxlength="5000" @error('description_en') aria-invalid="true" @enderror aria-describedby="e-desc-en"></textarea>
                    <span class="error" id="e-desc-en">@error('description_en'){{ $message }}@enderror</span>
                </div>
            @endunless
        </section>

        {{-- Images: 1 to 8, the first is the card picture (D-068). --}}
        <section class="pbox">
            <h2>{{ __('admin.product.images') }}</h2>
            <p class="muted small" id="images-hint">{{ __('admin.product.images_hint') }}</p>
            <ul class="pimages edit">
                @foreach ($images as $i => $image)
                    <li wire:key="img-{{ $image['id'] ?? 'new-'.$image['photo'] }}">
                        @if ($image['photo'] !== null)
                            <span class="pthumb"><img src="{{ $photos[$image['photo']]->temporaryUrl() }}" alt=""></span>
                        @else
                            <x-thumb :path="$image['path']" />
                        @endif
                        @if ($i === 0)<small>{{ __('admin.product.image_first') }}</small>@endif
                        <span class="pimgtools">
                            <button type="button" wire:click="moveImage({{ $i }}, -1)" @disabled($i === 0) aria-label="{{ __('admin.product.image_up') }}">→</button>
                            <button type="button" wire:click="moveImage({{ $i }}, 1)" @disabled($i === count($images) - 1) aria-label="{{ __('admin.product.image_down') }}">←</button>
                            <button type="button" wire:click="removeImage({{ $i }})">{{ __('admin.product.image_remove') }}</button>
                        </span>
                    </li>
                @endforeach
            </ul>
            @if (count($images) < \App\Livewire\Admin\ProductForm::MAX_IMAGES)
                <label class="btn line pupload" for="f-photos">{{ __('admin.product.images_add') }}</label>
                <input class="sr" id="f-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple wire:model="newPhotos" aria-describedby="images-hint e-images">
            @endif
            <span class="error" id="e-images" role="alert">@error('images'){{ $message }}@enderror @error('newPhotos.*'){{ $message }}@enderror</span>
        </section>

        {{-- Options and variants (D-059, D-069). --}}
        <section class="pbox">
            <h2>{{ __('admin.product.variants') }}</h2>
            <label class="check"><input type="checkbox" wire:model.live="has_variants"> {{ __('admin.product.has_variants') }}</label>

            @if ($has_variants)
                @foreach ($options as $i => $option)
                    <div class="pgrid poption" wire:key="opt-{{ $i }}">
                        <div>
                            <label for="o-name-{{ $i }}">{{ __('admin.product.option_name') }}</label>
                            <input class="input" id="o-name-{{ $i }}" type="text" maxlength="50" placeholder="{{ __('admin.product.option_name_hint') }}" wire:model.live.blur="options.{{ $i }}.name" @error('options.'.$i.'.name') aria-invalid="true" @enderror>
                            <span class="error">@error('options.'.$i.'.name'){{ $message }}@enderror</span>
                        </div>
                        <div>
                            <label for="o-values-{{ $i }}">{{ __('admin.product.option_values') }}</label>
                            <input class="input" id="o-values-{{ $i }}" type="text" placeholder="{{ __('admin.product.option_values_hint') }}" wire:model.live.blur="options.{{ $i }}.values" @error('options.'.$i.'.values') aria-invalid="true" @enderror>
                            <span class="error">@error('options.'.$i.'.values'){{ $message }}@enderror</span>
                        </div>
                        @unless ($forMerchant)
                            <div>
                                <label for="o-name-en-{{ $i }}">{{ __('admin.product.option_name_en') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                                <input class="input" id="o-name-en-{{ $i }}" type="text" dir="ltr" lang="en" maxlength="50" placeholder="Color" wire:model="options.{{ $i }}.name_en" @error('options.'.$i.'.name_en') aria-invalid="true" @enderror>
                                <span class="error">@error('options.'.$i.'.name_en'){{ $message }}@enderror</span>
                            </div>
                            <div>
                                <label for="o-values-en-{{ $i }}">{{ __('admin.product.option_values_en') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                                <input class="input" id="o-values-en-{{ $i }}" type="text" dir="ltr" lang="en" placeholder="Red, Blue" wire:model="options.{{ $i }}.values_en" aria-describedby="h-values-en-{{ $i }}" @error('options.'.$i.'.values_en') aria-invalid="true" @enderror>
                                <small class="muted" id="h-values-en-{{ $i }}">{{ __('admin.product.option_values_en_hint') }}</small>
                                <span class="error">@error('options.'.$i.'.values_en'){{ $message }}@enderror</span>
                            </div>
                        @endunless
                        <div class="full"><button class="link" type="button" wire:click="removeOption({{ $i }})">{{ __('admin.product.option_remove') }}</button></div>
                    </div>
                @endforeach
                @if (count($options) < \App\Livewire\Admin\ProductForm::MAX_OPTIONS)
                    <button class="btn line" type="button" wire:click="addOption">{{ __('admin.product.option_add') }}</button>
                @endif
                <span class="error">@error('options'){{ $message }}@enderror</span>
            @endif

            <div class="ptable">
                <table class="pvariants">
                    <thead>
                        <tr>
                            @if ($has_variants)<th>{{ __('admin.product.variant') }}</th>@endif
                            <th>{{ __('admin.product.sku') }}</th>
                            <th>{{ __('admin.product.price') }}</th>
                            <th>{{ __('admin.product.compare_at') }}</th>
                            <th>{{ __('admin.product.qty') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($variants as $i => $v)
                            <tr wire:key="var-{{ implode('|', $v['values']) ?: 'one' }}">
                                @if ($has_variants)<th scope="row">{{ implode(' / ', $v['values']) }}</th>@endif
                                @foreach (['sku' => 'text', 'price' => 'decimal', 'compare_at_price' => 'decimal', 'qty' => 'numeric'] as $field => $mode)
                                    @if ($field === 'qty' && $v['id'] !== null)
                                        {{-- A kept variant's quantity changes only through its item card (D-282). --}}
                                        <td class="nowrap"><span class="num">{{ $v['qty'] }}</span> <a class="link small" href="{{ route($forMerchant ? 'merchant.stock' : 'admin.stock', $v['id']) }}">{{ __('stock.card') }}</a></td>
                                        @continue
                                    @endif
                                    <td>
                                        <input class="input num" type="text" dir="ltr" inputmode="{{ $mode }}" wire:model="variants.{{ $i }}.{{ $field }}"
                                            aria-label="{{ __('admin.product.'.($field === 'compare_at_price' ? 'compare_at' : $field)) }} {{ implode(' / ', $v['values']) }}"
                                            @error('variants.'.$i.'.'.$field) aria-invalid="true" @enderror>
                                        <span class="error">@error('variants.'.$i.'.'.$field){{ $message }}@enderror</span>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small muted">{{ __('stock.form_note') }}</p>
        </section>

        @if ($merchantProduct)
            <section class="pbox">@include('livewire.admin.partials.commission')</section>
        @endif

        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ __('confirm.product_save') }}" wire:loading.attr="disabled">{{ __('admin.product.save') }}</button>
            <x-form-discard />
        </div>
    </form>
</div>
