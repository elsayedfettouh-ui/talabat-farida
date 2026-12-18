{{-- How many products the home page's "new" section shows (docs/15-pre-launch.md, part 40, D-494). --}}
<section class="pbox hpick" aria-labelledby="hn-title">
    <h2 id="hn-title">{{ __('admin.new_count.title') }}</h2>
    <p class="muted">{{ __('admin.new_count.hint') }}</p>

    <div class="hp-search">
        <label for="hn-count">{{ __('admin.new_count.label') }}</label>
        <select class="input" id="hn-count" wire:model.number="count" aria-describedby="hn-note" @error('count') aria-invalid="true" @enderror>
            @foreach ($counts as $n)
                <option value="{{ $n }}">{{ __($n > 10 ? 'admin.new_count.option_many' : 'admin.new_count.option', ['n' => $n]) }}</option>
            @endforeach
        </select>
        <small class="muted" id="hn-note">{{ __('admin.new_count.note') }}</small>
        @error('count') <p class="error" role="alert">{{ $message }}</p> @enderror
    </div>

    <div class="pactions">
        <button class="btn" type="button" wire:click="save" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.new_count.save') }}</button>
    </div>
</section>
