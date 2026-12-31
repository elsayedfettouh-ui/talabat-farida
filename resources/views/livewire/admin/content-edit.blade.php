{{-- One store text in fixed parts (docs/15-pre-launch.md, part 13.3, D-333 to D-339). --}}
@php
    // The preview opens its tab on the click, so no popup blocker stops it, then goes to the draft.
    // The English texts are typed from the left (docs/15-pre-launch.md, part 54).
    $side = $english ? 'dir=ltr lang=en' : '';
    $page_key = \App\Content\Content::page($key);
    $open = fn (string $call) => "const w = window.open('', '_blank'); \$wire.{$call}.then(url => url ? (w.location = url) : w.close())";
@endphp
<div class="cedit">
    <x-panel-back :href="route('admin.content')" :to="__('admin.content.title')" />
    <div class="phead">
        <h1 tabindex="-1">{{ $name }}</h1>
        <span class="muted">{{ __('admin.content.version_n', ['n' => $loaded]) }}</span>
    </div>

    {{-- The banner's products, the featured product, the essentials category and the "new" count, each with its own save, above the texts (docs/15-pre-launch.md, parts 37 to 40). --}}
    @if ($key === 'home')
        <livewire:admin.home-products kind="hero" wire:key="pick-hero" />
        <livewire:admin.home-products kind="featured" wire:key="pick-featured" />
        <livewire:admin.home-category wire:key="pick-essentials" />
        <livewire:admin.home-new-count wire:key="pick-new-count" />
    @endif

    <form wire:submit="save" novalidate data-edit>
        @error('stale') <p class="error" role="alert">{{ $message }}</p> @enderror
        @error('body') <p class="error" role="alert">{{ $message }}</p> @enderror

        @if ($page['fields'])
            <section class="pbox">
                <h2>{{ __('admin.content.texts') }}</h2>
                @foreach ($page['fields'] as $field => $max)
                    <div wire:key="f-{{ $field }}">
                        <label for="c-{{ $field }}">{{ __('admin.content.fields.'.$field) }}@if (in_array($page_key.'.'.$field, \App\Livewire\Admin\ContentEdit::OPTIONAL, true)) <span class="muted">{{ __('admin.optional') }}</span>@endif</label>
                        @if ($max > 160)
                            <textarea class="input" {{ $side }} id="c-{{ $field }}" rows="{{ \App\Livewire\Admin\ContentEdit::LINES[$page_key.'.'.$field] ?? 3 }}" maxlength="{{ $max }}" wire:model="fields.{{ $field }}" aria-describedby="h-{{ $field }}" @error('fields.'.$field) aria-invalid="true" @enderror></textarea>
                        @else
                            <input class="input" {{ $side }} id="c-{{ $field }}" type="text" maxlength="{{ $max }}" wire:model="fields.{{ $field }}" aria-describedby="h-{{ $field }}" @error('fields.'.$field) aria-invalid="true" @enderror>
                        @endif
                        <small class="muted" id="h-{{ $field }}">{{ __('admin.content.max', ['n' => $max]) }}@if (\Illuminate\Support\Facades\Lang::has('admin.content.field_hints.'.$page_key.'.'.$field)) {{ __('admin.content.field_hints.'.$page_key.'.'.$field) }}@endif</small>
                        <span class="error">@error('fields.'.$field){{ $message }}@enderror</span>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($places)
            {{-- The places inside the text, each with what it becomes now (docs/15-pre-launch.md, parts 58.12 and 58.13, D-561, D-562). --}}
            <section class="pbox">
                <h2>{{ __('admin.content.places.title') }}</h2>
                <p class="muted small" style="margin:0">{{ __('admin.content.places.hint') }} {{ __('admin.content.places.hint_'.$page_key) }}</p>
                <div class="ptable">
                    <table>
                        <thead>
                            <tr>
                                <th>{{ __('admin.content.places.place') }}</th>
                                <th>{{ __('admin.content.places.shows') }}</th>
                                <th>{{ __('admin.content.places.must') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($places as $row)
                                <tr>
                                    <td class="nowrap"><bdi>{{ $row['place'] }}</bdi></td>
                                    <td><bdi>{{ $row['shows'] }}</bdi></td>
                                    <td>{{ $row['must'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($page['intro'])
            <section class="pbox">
                <h2>{{ __('admin.content.intro') }}</h2>
                @foreach ($intro as $i => $text)
                    <div class="cline" wire:key="i-{{ $i }}">
                        <label class="sr" for="c-intro-{{ $i }}">{{ __('admin.content.paragraph') }} {{ $i + 1 }}</label>
                        <textarea class="input" {{ $side }} id="c-intro-{{ $i }}" rows="3" maxlength="{{ \App\Content\Content::TEXT_MAX }}" wire:model="intro.{{ $i }}" @error('intro.'.$i) aria-invalid="true" @enderror></textarea>
                        <button class="link danger" type="button" wire:click="removeIntro({{ $i }})">{{ __('admin.content.remove') }}</button>
                        <span class="error">@error('intro.'.$i){{ $message }}@enderror</span>
                    </div>
                @endforeach
                <div><button class="btn line small" type="button" wire:click="addIntro">{{ __('admin.content.add_paragraph') }}</button></div>
            </section>
        @endif

        @if ($page['sections'])
            @foreach ($sections as $s => $section)
                <section class="pbox" wire:key="s-{{ $s }}-{{ count($sections) }}">
                    <div class="phead">
                        <h2>{{ __('admin.content.section_n', ['n' => $s + 1]) }}</h2>
                        <div class="prow-acts">
                            @if ($s > 0)<button class="link" type="button" wire:click="moveSection({{ $s }}, -1)">{{ __('admin.content.up') }}</button>@endif
                            @if ($s < count($sections) - 1)<button class="link" type="button" wire:click="moveSection({{ $s }}, 1)">{{ __('admin.content.down') }}</button>@endif
                            <button class="link danger" type="button" wire:click="removeSection({{ $s }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('admin.content.remove_section_confirm') }}">{{ __('admin.content.remove_section') }}</button>
                        </div>
                    </div>
                    <div>
                        <label for="c-s{{ $s }}-title">{{ __('admin.content.section_title') }}</label>
                        <input class="input" {{ $side }} id="c-s{{ $s }}-title" type="text" maxlength="{{ \App\Content\Content::TITLE_MAX }}" wire:model="sections.{{ $s }}.title" @error('sections.'.$s.'.title') aria-invalid="true" @enderror>
                        <span class="error">@error('sections.'.$s.'.title'){{ $message }}@enderror</span>
                    </div>
                    @foreach (['text' => 'paragraph', 'list' => 'point'] as $part => $label)
                        <fieldset class="cpart">
                            <legend>{{ __('admin.content.'.($part === 'text' ? 'paragraphs' : 'points')) }}</legend>
                            @foreach ($section[$part] as $i => $line)
                                <div class="cline" wire:key="s{{ $s }}-{{ $part }}-{{ $i }}">
                                    <label class="sr" for="c-s{{ $s }}-{{ $part }}-{{ $i }}">{{ __('admin.content.'.$label) }} {{ $i + 1 }}</label>
                                    @if ($part === 'text')
                                        <textarea class="input" {{ $side }} id="c-s{{ $s }}-{{ $part }}-{{ $i }}" rows="3" maxlength="{{ \App\Content\Content::TEXT_MAX }}" wire:model="sections.{{ $s }}.{{ $part }}.{{ $i }}" @error('sections.'.$s.'.'.$part.'.'.$i) aria-invalid="true" @enderror></textarea>
                                    @else
                                        <input class="input" {{ $side }} id="c-s{{ $s }}-{{ $part }}-{{ $i }}" type="text" maxlength="{{ \App\Content\Content::TEXT_MAX }}" wire:model="sections.{{ $s }}.{{ $part }}.{{ $i }}" @error('sections.'.$s.'.'.$part.'.'.$i) aria-invalid="true" @enderror>
                                    @endif
                                    <button class="link danger" type="button" wire:click="removeLine({{ $s }}, '{{ $part }}', {{ $i }})">{{ __('admin.content.remove') }}</button>
                                    <span class="error">@error('sections.'.$s.'.'.$part.'.'.$i){{ $message }}@enderror</span>
                                </div>
                            @endforeach
                            <div><button class="btn line small" type="button" wire:click="addLine({{ $s }}, '{{ $part }}')">{{ __('admin.content.add_'.$label) }}</button></div>
                        </fieldset>
                    @endforeach
                    <div>
                        <label for="c-s{{ $s }}-link">{{ __('admin.content.link') }} <span class="muted">{{ __('admin.optional') }}</span></label>
                        <select class="input" id="c-s{{ $s }}-link" wire:model="sections.{{ $s }}.link" aria-describedby="h-s{{ $s }}-link">
                            <option value="">{{ __('admin.content.no_link') }}</option>
                            @foreach ($links as $link)
                                <option value="{{ $link }}">{{ __('store.content.links.'.$link) }}</option>
                            @endforeach
                        </select>
                        <small class="muted" id="h-s{{ $s }}-link">{{ __('admin.content.link_hint') }}</small>
                    </div>
                </section>
            @endforeach
            <div><button class="btn line" type="button" wire:click="addSection">{{ __('admin.content.add_section') }}</button></div>
        @endif

        {{-- The text can be long: what stopped the save shows by its button too, not only up by the field (part 58.12). --}}
        @if ($errors->any()) <p class="error" role="alert">{{ __('admin.content.check', ['problem' => $errors->first()]) }}</p> @endif
        <div class="pactions">
            <button class="btn" type="submit" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.save') }}</button>
            <x-form-discard />
            <button class="btn line" type="button" x-data x-on:click="{{ $open('preview()') }}">{{ __('admin.content.preview') }}</button>
        </div>
    </form>

    <section class="pbox">
        <h2>{{ __('admin.content.versions') }}</h2>
        <div class="ptable">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('admin.content.version') }}</th>
                        <th>{{ __('admin.content.saved_at') }}</th>
                        <th>{{ __('admin.content.saved_by') }}</th>
                        <th><span class="sr">{{ __('admin.content.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($versions as $v)
                        <tr wire:key="v-{{ $v->version }}">
                            <td class="num">{{ $v->version }}@if ($v->restored_from) <span class="muted small">({{ __('admin.content.restored_from', ['n' => $v->restored_from]) }})</span>@endif</td>
                            <td class="num nowrap">{{ $v->created_at?->display()->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $v->admin?->name ?? __('admin.content.first') }}</td>
                            <td class="nowrap">
                                <button class="link" type="button" x-data x-on:click="{{ $open('view('.$v->version.')') }}">{{ __('admin.content.view') }}</button>
                                @if ($v->version !== $loaded)
                                    <button class="link" type="button" wire:click="restore({{ $v->version }})" data-confirm="{{ __('admin.content.restore_confirm', ['n' => $v->version]) }}">{{ __('admin.content.restore') }}</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
