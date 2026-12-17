<div>
    <p class="crumbs"><a class="link" href="{{ route('admin.products', ['tab' => 'edits']) }}">{{ __('admin.products.tabs.edits') }}</a></p>
    <h1 tabindex="-1">{{ __('admin.revision.title') }}: {{ $product->name }}</h1>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    @if (! $revision)
        <p class="note">{{ __('admin.revision.none') }}</p>
        <a class="link" href="{{ route('admin.products.show', $product) }}">{{ __('admin.back') }}</a>
    @else
        <p class="muted">{{ __('admin.revision.by', ['name' => $revision->merchantUser?->name ?? '—', 'date' => $revision->updated_at->display()->format('Y-m-d H:i')]) }}</p>

        <section class="pbox">
            @if ($diff)
                <div class="ptable">
                    <table class="pdiff">
                        <thead>
                            <tr><th>{{ __('admin.revision.field') }}</th><th>{{ __('admin.revision.current') }}</th><th>{{ __('admin.revision.edited') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($diff as $row)
                                <tr>
                                    <th scope="row">{{ $row['field'] }}</th>
                                    <td class="old pre">{{ $row['old'] }}</td>
                                    <td class="new pre">{{ $row['new'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="note">{{ __('admin.revision.no_changes') }}</p>
            @endif
        </section>

        <section class="pbox pcompare">
            <div>
                <h2>{{ __('admin.revision.images_now') }}</h2>
                <ul class="pimages">
                    @foreach ($imagesNow as $image)
                        <li><x-thumb :path="$image['path']" /></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2>{{ __('admin.revision.images_new') }}</h2>
                <ul class="pimages">
                    @foreach ($imagesNew as $image)
                        <li @class(['added' => empty($image['id'])])><x-thumb :path="$image['path']" /></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="pbox">
            @include('livewire.admin.partials.commission')
            <div class="pactions">
                <button class="btn" type="button" wire:click="approve" data-confirm="{{ __('confirm.revision_approve') }}" wire:loading.attr="disabled">{{ __('admin.revision.approve') }}</button>
                <button class="btn line" type="button" wire:click="ask('reject')">{{ __('admin.revision.reject') }}</button>
            </div>
        </section>

        @if ($asking)
            @include('livewire.admin.partials.reason', ['title' => __('admin.products.reject_title'), 'button' => __('admin.revision.reject')])
        @endif
    @endif
</div>
