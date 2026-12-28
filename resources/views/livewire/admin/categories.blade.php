<div>
    <h1 tabindex="-1">{{ __('admin.categories.title') }}</h1>

    @error('delete') <p class="error" role="alert">{{ $message }}</p> @enderror

    <div class="ptable">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.categories.order') }}</th>
                    <th>{{ __('admin.categories.name') }}</th>
                    <th>{{ __('admin.categories.slug') }}</th>
                    <th>{{ __('admin.categories.art') }}</th>
                    <th>{{ __('admin.categories.products') }}</th>
                    <th><span class="sr">{{ __('admin.categories.edit') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categories as $c)
                    <tr wire:key="c-{{ $c->id }}">
                        <td class="num">{{ $c->sort_order }}</td>
                        <td>{{ $c->name }}@if ($c->name_en)<br><bdi class="small muted" lang="en">{{ $c->name_en }}</bdi>@endif</td>
                        <td><bdi>/c/{{ $c->slug }}</bdi></td>
                        <td>@if ($c->art)<span class="pthumb small"><x-art :name="$c->art" /></span>@endif</td>
                        <td class="num">{{ $c->products_count }}</td>
                        <td class="nowrap">
                            <button class="link" type="button" wire:click="edit({{ $c->id }})">{{ __('admin.categories.edit') }}</button>
                            <button class="link danger" type="button" wire:click="delete({{ $c->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('admin.categories.delete_confirm', ['name' => $c->name]) }}">{{ __('admin.categories.delete') }}</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <form class="pbox" wire:submit="save" novalidate>
        <h2>{{ $editing ? __('admin.categories.edit').': '.$name : __('admin.categories.new') }}</h2>
        <div class="pgrid">
            <div>
                <label for="c-name">{{ __('admin.categories.name') }}</label>
                <input class="input" id="c-name" type="text" maxlength="100" wire:model.live.blur="name" @error('name') aria-invalid="true" @enderror aria-describedby="e-c-name">
                <span class="error" id="e-c-name">@error('name'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-name-en">{{ __('admin.categories.name_en') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                <input class="input" id="c-name-en" type="text" dir="ltr" lang="en" maxlength="100" wire:model="name_en" @error('name_en') aria-invalid="true" @enderror aria-describedby="h-c-name-en e-c-name-en">
                <small class="muted" id="h-c-name-en">{{ __('admin.categories.name_en_hint') }}</small>
                <span class="error" id="e-c-name-en">@error('name_en'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-slug">{{ __('admin.categories.slug') }}</label>
                <input class="input" id="c-slug" type="text" dir="ltr" maxlength="100" wire:model.live.blur="slug" @error('slug') aria-invalid="true" @enderror aria-describedby="h-c-slug e-c-slug">
                <small class="muted" id="h-c-slug">{{ __('admin.categories.slug_hint') }}</small>
                <span class="error" id="e-c-slug">@error('slug'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-art">{{ __('admin.categories.art') }}</label>
                <select class="input" id="c-art" wire:model.live="art">
                    <option value="">—</option>
                    @foreach ($arts as $a)
                        <option value="{{ $a }}">{{ $a }}</option>
                    @endforeach
                </select>
                @if ($art)<span class="pthumb small"><x-art :name="$art" /></span>@endif
                <span class="error">@error('art'){{ $message }}@enderror</span>
            </div>
            <div>
                <label for="c-order">{{ __('admin.categories.order') }}</label>
                <input class="input num" id="c-order" type="text" inputmode="numeric" dir="ltr" wire:model="sort_order" @error('sort_order') aria-invalid="true" @enderror>
                <span class="error">@error('sort_order'){{ $message }}@enderror</span>
            </div>
        </div>
        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ $editing ? __('confirm.save') : __('confirm.category_add') }}" wire:loading.attr="disabled">{{ $editing ? __('admin.save') : __('admin.categories.add') }}</button>
            @if ($editing)
                <button class="btn line" type="button" wire:click="startNew">{{ __('admin.cancel') }}</button>
            @endif
        </div>
    </form>
</div>
