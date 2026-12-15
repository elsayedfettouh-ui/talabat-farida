<div>
    <div class="phead">
        <h1 tabindex="-1">{{ __('merchant.products.title') }}</h1>
        <a class="btn" href="{{ route('merchant.products.create') }}">{{ __('merchant.products.new') }}</a>
    </div>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach (\App\Livewire\Merchant\ProductList::TABS as $t)
                <button type="button" role="tab" aria-selected="{{ $current === $t ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $t }}')">
                    {{ __('merchant.products.tabs.'.$t) }} <span class="num">({{ $counts[$t] }})</span>
                </button>
            @endforeach
        </div>
        <div class="pfilters">
            <label class="psearch">
                <span class="sr">{{ __('admin.search') }}</span>
                <input class="input" type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('admin.products.search') }}">
            </label>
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
                    {{-- Picture and name in one cell, then price and quantity, so phones see them without scrolling (docs/19-panels-redesign-2.md, part 7, D-379). --}}
                    <th>{{ __('admin.product.name') }}</th>
                    <th>{{ __('admin.product.price') }}</th>
                    <th>{{ __('admin.products.qty_total') }}</th>
                    <th>{{ __('admin.product.category') }}</th>
                    <th>{{ __('admin.commission') }}</th>
                    <th>{{ __('admin.date') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $p)
                    @php
                        $sorted = $p->variants->pluck('price')->map(fn ($v) => \App\Support\Money::fromStored($v))->sortBy(fn ($v) => \App\Support\Money::toMinor($v));
                        $low = $sorted->first();
                        $high = $sorted->last();
                    @endphp
                    <tr wire:key="p-{{ $p->id }}">
                        <td>
                            <div class="pname">
                                <x-thumb :path="$p->images->first()?->path" :art="$p->category?->art ?? 'basket'" />
                                <span>
                                    <a class="link" href="{{ route('merchant.products.show', $p) }}">{{ $p->name }}</a>
                                    @if ($p->pendingRevision)
                                        <span class="pbadge pending">{{ __('merchant.products.has_edit') }}</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td class="num nowrap">
                            @if ($low !== null)
                                {{ $low === $high ? $low : $low.' – '.$high }} <small>{{ \App\Support\Currency::symbol() }}</small>
                            @endif
                        </td>
                        <td class="num">{{ $p->variants->sum('qty') }}</td>
                        <td>{{ $p->category?->name }}</td>
                        <td class="nowrap">{{ $p->commission_type ? \App\Admin\Commission::text($p->commission_type, $p->commission_value) : '—' }}</td>
                        <td class="num">{{ $p->updated_at->display()->format('Y-m-d') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $products->links() }}
</div>
