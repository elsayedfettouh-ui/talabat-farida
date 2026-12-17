<div>
    <h1 tabindex="-1">{{ __('admin.coupons.title') }}</h1>
    <p class="muted">{!! __('admin.coupons.hint', ['example' => '<bdi dir="ltr" class="num">'.e(url('/products').'?coupon=SALE10').'</bdi>']) !!}</p>

    @error('delete') <p class="error" role="alert">{{ $message }}</p> @enderror

    @if ($coupons->isEmpty())
        <p class="muted">{{ __('admin.coupons.none') }}</p>
    @else
        <div class="ptable">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('admin.coupons.code') }}</th>
                        <th>{{ __('admin.coupons.discount') }}</th>
                        <th>{{ __('admin.coupons.min_order') }}</th>
                        <th>{{ __('admin.coupons.period') }}</th>
                        <th>{{ __('admin.coupons.uses') }}</th>
                        <th>{{ __('admin.coupons.state') }}</th>
                        <th><span class="sr">{{ __('admin.coupons.edit') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($coupons as $c)
                        @php($state = $c->status($c->using_orders_count))
                        <tr wire:key="cp-{{ $c->id }}">
                            <td><bdi dir="ltr"><strong>{{ $c->code }}</strong></bdi></td>
                            <td class="nowrap">{{ $c->shown() }}</td>
                            <td class="nowrap">@if ($c->min_order !== null)<x-amount :stored="(string) $c->min_order" />@else — @endif</td>
                            <td class="nowrap"><bdi>{{ $c->starts_at->display()->format('Y-m-d H:i') }}</bdi><br><span class="small muted">@if ($c->ends_at)<bdi>{{ $c->ends_at->display()->format('Y-m-d H:i') }}</bdi>@else{{ __('admin.coupons.no_end') }}@endif</span></td>
                            <td class="num">{{ $c->max_uses === null ? $c->using_orders_count : __('admin.coupons.uses_of', ['uses' => $c->using_orders_count, 'max' => $c->max_uses]) }}</td>
                            <td><span @class(['pbadge', 'pending' => $state === 'scheduled', 'rejected' => in_array($state, ['ended', 'used_up', 'paused'], true)])>{{ __('admin.coupons.states.'.$state) }}</span></td>
                            <td class="prow-acts">
                                <button class="link" type="button" wire:click="edit({{ $c->id }})">{{ __('admin.coupons.edit') }}</button>
                                <button class="link" type="button" wire:click="toggle({{ $c->id }})" data-confirm="{{ __($c->is_active ? 'confirm.coupon_pause' : 'confirm.coupon_resume', ['code' => $c->code]) }}">{{ __($c->is_active ? 'admin.coupons.pause' : 'admin.coupons.resume') }}</button>
                                @if ($c->using_orders_count === 0)
                                    <button class="link danger" type="button" wire:click="delete({{ $c->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('admin.coupons.delete_confirm', ['code' => $c->code]) }}">{{ __('admin.coupons.delete') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <form class="pbox" wire:submit="save" novalidate>
        <h2>{{ $editing ? __('admin.coupons.edit').': '.$code : __('admin.coupons.new') }}</h2>
        <div class="pgrid">
            <div>
                <label for="cp-code">{{ __('admin.coupons.code') }}</label>
                <input class="input" id="cp-code" type="text" dir="ltr" maxlength="30" autocomplete="off" spellcheck="false" style="text-transform:uppercase" wire:model="code" @error('code') aria-invalid="true" @enderror aria-describedby="h-cp-code e-cp-code">
                <small class="muted" id="h-cp-code">{{ __('admin.coupons.code_hint') }}</small>
                <span class="error" id="e-cp-code">@error('code'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="cp-type">{{ __('admin.coupons.type') }}</label>
                <select class="input" id="cp-type" wire:model.live="type">
                    @foreach ($types as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
                <span class="error">@error('type'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="cp-value">{{ __('admin.coupons.value') }} ({{ $type === 'percent' ? '%' : \App\Support\Currency::symbol() }})</label>
                <input class="input num" id="cp-value" type="text" inputmode="decimal" dir="ltr" wire:model="value" @error('value') aria-invalid="true" @enderror aria-describedby="h-cp-value e-cp-value">
                <small class="muted" id="h-cp-value">{{ __('admin.coupons.value_hint') }}</small>
                <span class="error" id="e-cp-value">@error('value'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="cp-min">{{ __('admin.coupons.min_order') }} ({{ \App\Support\Currency::symbol() }})</label>
                <input class="input num" id="cp-min" type="text" inputmode="decimal" dir="ltr" wire:model="min_order" @error('min_order') aria-invalid="true" @enderror>
                <span class="error">@error('min_order'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="cp-start">{{ __('admin.coupons.starts_at') }}</label>
                <input class="input" id="cp-start" type="datetime-local" wire:model="starts_at" @error('starts_at') aria-invalid="true" @enderror>
                <span class="error">@error('starts_at'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="cp-end">{{ __('admin.coupons.ends_at') }}</label>
                <input class="input" id="cp-end" type="datetime-local" wire:model="ends_at" @error('ends_at') aria-invalid="true" @enderror>
                <span class="error">@error('ends_at'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="cp-max">{{ __('admin.coupons.max_uses') }}</label>
                <input class="input num" id="cp-max" type="text" inputmode="numeric" dir="ltr" wire:model="max_uses" @error('max_uses') aria-invalid="true" @enderror>
                <span class="error">@error('max_uses'){{ $message }}@enderror</span>
            </div>
            <div>
                <label class="check"><input type="checkbox" wire:model="once_per_phone"> <span>{{ __('admin.coupons.once_per_phone') }}</span></label>
            </div>
        </div>
        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ $editing ? __('confirm.save') : __('confirm.coupon_add') }}" wire:loading.attr="disabled">{{ $editing ? __('admin.save') : __('admin.coupons.add') }}</button>
            @if ($editing)
                <button class="btn line" type="button" wire:click="startNew">{{ __('admin.cancel') }}</button>
            @endif
        </div>
    </form>
</div>
