{{-- Home page products, one card per kind: the banner's products in order, or the featured product (docs/15-pre-launch.md, parts 37 and 38). --}}
<section class="pbox hpick" aria-labelledby="hp-title-{{ $kind }}">
    <h2 id="hp-title-{{ $kind }}">{{ __("admin.{$kind}.title") }}</h2>
    <p class="muted">{{ __("admin.{$kind}.hint", ['n' => $max, 's' => \App\Support\HomePicks::SECONDS]) }}</p>
    @error('ids') <p class="error" role="alert">{{ $message }}</p> @enderror

    @if ($rows)
        <ol class="hp-list" aria-label="{{ __('admin.hero.picked') }}">
            @foreach ($rows as $i => $row)
                @php($name = $row['product']?->name ?? __('admin.hero.deleted'))
                <li wire:key="hp-{{ $row['id'] }}">
                    @if ($max > 1)<span class="hp-n num" aria-hidden="true">{{ $i + 1 }}</span>@endif
                    <x-thumb :path="$row['product']?->images->first()?->path" :art="$row['product']?->category?->art ?? 'basket'" />
                    <span class="hp-name">
                        <span>{{ $name }}</span>
                        @if ($row['shown'])
                            <x-price :amount="$row['price']" />
                        @else
                            <span class="pbadge rejected">{{ __('admin.hero.not_shown') }}</span>
                        @endif
                    </span>
                    <span class="prow-acts">
                        @if ($i > 0)<button class="link" type="button" wire:click="move({{ $i }}, -1)" aria-label="{{ __('admin.hero.move_up', ['name' => $name]) }}">{{ __('admin.content.up') }}</button>@endif
                        @if ($i < count($rows) - 1)<button class="link" type="button" wire:click="move({{ $i }}, 1)" aria-label="{{ __('admin.hero.move_down', ['name' => $name]) }}">{{ __('admin.content.down') }}</button>@endif
                        <button class="link danger" type="button" wire:click="remove({{ $i }})" aria-label="{{ __("admin.{$kind}.remove_named", ['name' => $name]) }}">{{ __('admin.hero.remove') }}</button>
                    </span>
                </li>
            @endforeach
        </ol>
    @endif

    @if (count($rows) < $max)
        <div class="hp-search">
            <label for="hp-q-{{ $kind }}">{{ __('admin.hero.search') }}</label>
            <input class="input" id="hp-q-{{ $kind }}" type="search" autocomplete="off" wire:model.live.debounce.300ms="q" aria-describedby="hp-q-hint-{{ $kind }}" aria-controls="hp-results-{{ $kind }}">
            <small class="muted" id="hp-q-hint-{{ $kind }}">{{ __('admin.hero.search_hint') }}</small>
            <div id="hp-results-{{ $kind }}" aria-live="polite">
                @if ($results)
                    <ul class="hp-list">
                        @foreach ($results as $row)
                            <li wire:key="hr-{{ $row['product']->id }}">
                                <x-thumb :path="$row['product']->images->first()?->path" :art="$row['product']->category?->art ?? 'basket'" />
                                <span class="hp-name"><span>{{ $row['product']->name }}</span> <x-price :amount="$row['price']" /></span>
                                <button class="btn line" type="button" wire:click="add({{ $row['product']->id }})" aria-label="{{ __("admin.{$kind}.add_named", ['name' => $row['product']->name]) }}">{{ __('admin.hero.add') }}</button>
                            </li>
                        @endforeach
                    </ul>
                @elseif (trim($q) !== '')
                    <p class="muted">{{ __('admin.hero.none_found') }}</p>
                @endif
            </div>
        </div>
    @else
        <p class="muted">{{ __("admin.{$kind}.full", ['n' => $max]) }}</p>
    @endif

    <div class="pactions">
        <button class="btn" type="button" wire:click="save" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __("admin.{$kind}.save") }}</button>
    </div>
</section>
