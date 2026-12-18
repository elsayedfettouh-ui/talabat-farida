{{-- The category of the home page's essentials section (docs/15-pre-launch.md, part 39, D-493). --}}
<section class="pbox hpick" aria-labelledby="hc-title">
    <h2 id="hc-title">{{ __('admin.essentials.title') }}</h2>
    <p class="muted">{{ __('admin.essentials.hint') }}</p>
    @if ($deleted)
        <p class="error" role="alert">{{ __('admin.essentials.deleted') }}</p>
    @endif

    <div class="hp-search">
        <label for="hc-category">{{ __('admin.essentials.label') }}</label>
        <select class="input" id="hc-category" wire:model="categoryId" aria-describedby="hc-note" @error('categoryId') aria-invalid="true" @enderror>
            @if ($deleted || $categoryId === null)
                <option value="">{{ __('admin.essentials.choose') }}</option>
            @endif
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" wire:key="hc-{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>
        <small class="muted" id="hc-note">{{ __('admin.essentials.title_note', ['field' => __('admin.content.fields.essentials')]) }}</small>
        @error('categoryId') <p class="error" role="alert">{{ $message }}</p> @enderror
    </div>

    <div class="pactions">
        <button class="btn" type="button" wire:click="save" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.essentials.save') }}</button>
    </div>
</section>
