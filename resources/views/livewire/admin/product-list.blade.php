<div>
    <div class="phead">
        <h1 tabindex="-1">{{ $store ? __('admin.store.title') : __('admin.products.title') }}</h1>
        @if ($store)
            <a class="btn" href="{{ route('admin.store.products.create') }}">{{ __('admin.store.new') }}</a>
        @endif
    </div>
    @if ($store)
        <p class="note">{{ __('admin.product.live_note') }}</p>
    @endif

    <div class="ptools">
        @unless ($store)
            <div class="ptabs-row" role="tablist">
                @foreach (\App\Livewire\Admin\ProductList::TABS as $t)
                    <button type="button" role="tab" aria-selected="{{ $current === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                        {{ __('admin.products.tabs.'.$t) }} <span class="num">({{ $counts[$t] }})</span>
                    </button>
                @endforeach
            </div>
        @endunless
        <div class="pfilters">
            <label class="psearch">
                <span class="sr">{{ __('admin.search') }}</span>
                <input class="input" type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('admin.products.search') }}">
            </label>
            @unless ($store)
                <label>
                    <span class="sr">{{ __('admin.products.merchant') }}</span>
                    <select class="input" wire:model.live="merchant">
                        <option value="">{{ __('admin.products.all_merchants') }}</option>
                        @foreach ($merchants as $m)
                            <option value="{{ $m->id }}">{{ $m->trade_name }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <label>
                <span class="sr">{{ __('admin.product.category') }}</span>
                <select class="input" wire:model.live="category">
                    <option value="">{{ __('admin.products.all_categories') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    <th><span class="sr">{{ __('admin.products.picture') }}</span></th>
                    <th>{{ __('admin.product.name') }}</th>
                    @unless ($store)<th>{{ __('admin.products.merchant') }}</th>@endunless
                    <th>{{ __('admin.product.category') }}</th>
                    <th>{{ __('admin.product.price') }}</th>
                    <th>{{ __('admin.products.qty_total') }}</th>
                    <th>{{ __('admin.date') }}</th>
                    @if ($store)<th><span class="sr">{{ __('admin.store.delete') }}</span></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    @php
                        $prices = $p->variants->pluck('price')->map(fn ($v) => \App\Support\Money::fromStored($v));
                        $sorted = $prices->sortBy(fn ($v) => \App\Support\Money::toMinor($v));
                        $low = $sorted->first();
                        $high = $sorted->last();
                        $url = $store ? route('admin.store.products.edit', $p) : ($current === 'edits' ? route('admin.products.revision', $p) : route('admin.products.show', $p));
                    @endphp
                    <tr wire:key="p-{{ $p->id }}">
                        <td><x-thumb :path="$p->images->first()?->path" :art="$p->category?->art ?? 'basket'" /></td>
                        <td>
                            <a class="link" href="{{ $url }}">{{ $p->name }}</a>
                            @if ($store && $p->status !== \App\Enums\ProductStatus::Approved)
                                <span class="pbadge {{ $p->status->value }}">{{ __('admin.product_status.'.$p->status->value) }}</span>
                            @endif
                        </td>
                        @unless ($store)<td>{{ $p->merchant->trade_name }}</td>@endunless
                        <td>{{ $p->category?->name }}</td>
                        <td class="num nowrap">
                            @if ($low !== null)
                                {{ $low === $high ? $low : $low.' – '.$high }} <small>{{ \App\Support\Currency::symbol() }}</small>
                            @endif
                        </td>
                        <td class="num">{{ $p->variants->sum('qty') }}</td>
                        <td class="num">{{ $p->updated_at->display()->format('Y-m-d') }}</td>
                        @if ($store)
                            <td><button class="link danger" type="button" wire:click="delete({{ $p->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('admin.store.delete_confirm', ['name' => $p->name]) }}">{{ __('admin.store.delete') }}</button></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</div>
