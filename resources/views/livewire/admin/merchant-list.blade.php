<div>
    <h1 tabindex="-1">{{ __('admin.merchants.title') }}</h1>

    <div class="ptools">
        <div class="ptabs-row" role="tablist">
            @foreach (\App\Enums\MerchantStatus::cases() as $s)
                <button type="button" role="tab" aria-selected="{{ $current === $s ? 'true' : 'false' }}" wire:click="$set('status', '{{ $s->value }}')">
                    {{ __('admin.merchant_status.'.$s->value) }} <span class="num">({{ $counts[$s->value] ?? 0 }})</span>
                </button>
            @endforeach
            <button type="button" role="tab" aria-selected="{{ $current === 'changes' ? 'true' : 'false' }}" wire:click="$set('status', 'changes')">
                {{ __('admin.changes.tab') }} <span class="num">({{ $counts['changes'] ?? 0 }})</span>
            </button>
        </div>
        <label class="psearch">
            <span class="sr">{{ __('admin.search') }}</span>
            <input class="input" type="search" wire:model.live.debounce.400ms="q" placeholder="{{ __('admin.merchants.search') }}">
        </label>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.merchants.trade_name') }}</th>
                    <th>{{ __('admin.merchants.contact_name') }}</th>
                    <th>{{ __('admin.merchants.phone') }}</th>
                    <th>{{ __('admin.merchants.city') }}</th>
                    <th>{{ __('admin.merchants.registered') }}</th>
                    <th>{{ __('admin.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($merchants as $m)
                    <tr wire:key="m-{{ $m->id }}">
                        <td><a class="link" href="{{ route('admin.merchants.show', $m) }}">{{ $m->trade_name }}</a></td>
                        <td>{{ $m->contact_name }}</td>
                        <td><bdi class="num">{{ $m->phone }}</bdi></td>
                        <td>{{ $m->city }}</td>
                        <td class="num">{{ $m->created_at->display()->format('Y-m-d') }}</td>
                        <td><span class="pbadge {{ $m->status->value }}">{{ __('admin.merchant_status.'.$m->status->value) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $merchants->links() }}
</div>
