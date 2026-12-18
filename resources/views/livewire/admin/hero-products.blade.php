{{-- The products that take turns on the home banner, in order (docs/15-pre-launch.md, part 37, D-484 and D-485). --}}
<section class="pbox hpick" aria-labelledby="hp-title">
    <h2 id="hp-title">{{ __('admin.hero.title') }}</h2>
    <p class="muted">{{ __('admin.hero.hint', ['n' => $max, 's' => \App\Support\HomeHero::SECONDS]) }}</p>
    @error('ids') <p class="error" role="alert">{{ $message }}</p> @enderror

    @if ($rows)
        <ol class="hp-list" aria-label="{{ __('admin.hero.picked') }}">
            @foreach ($rows as $i => $row)
                @php($name = $row['product']?->name ?? __('admin.hero.deleted'))
                <li wire:key="hp-{{ $row['id'] }}">
                    <span class="hp-n num" aria-hidden="true">{{ $i + 1 }}</span>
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
                        <button class="link danger" type="button" wire:click="remove({{ $i }})" aria-label="{{ __('admin.hero.remove_named', ['name' => $name]) }}">{{ __('admin.hero.remove') }}</button>
                    </span>
                </li>
            @endforeach
        </ol>
    @endif

    @if (count($rows) < $max)
        <div class="hp-search">
            <label for="hp-q">{{ __('admin.hero.search') }}</label>
            <input class="input" id="hp-q" type="search" autocomplete="off" wire:model.live.debounce.300ms="q" aria-describedby="hp-q-hint" aria-controls="hp-results">
            <small class="muted" id="hp-q-hint">{{ __('admin.hero.search_hint') }}</small>
            <div id="hp-results" aria-live="polite">
                @if ($results)
                    <ul class="hp-list">
                        @foreach ($results as $row)
                            <li wire:key="hr-{{ $row['product']->id }}">
                                <x-thumb :path="$row['product']->images->first()?->path" :art="$row['product']->category?->art ?? 'basket'" />
                                <span class="hp-name"><span>{{ $row['product']->name }}</span> <x-price :amount="$row['price']" /></span>
                                <button class="btn line" type="button" wire:click="add({{ $row['product']->id }})" aria-label="{{ __('admin.hero.add_named', ['name' => $row['product']->name]) }}">{{ __('admin.hero.add') }}</button>
                            </li>
                        @endforeach
                    </ul>
                @elseif (trim($q) !== '')
                    <p class="muted">{{ __('admin.hero.none_found') }}</p>
                @endif
            </div>
        </div>
    @else
        <p class="muted">{{ __('admin.hero.full', ['n' => $max]) }}</p>
    @endif

    <div class="pactions">
        <button class="btn" type="button" wire:click="save" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.hero.save') }}</button>
    </div>
</section>
