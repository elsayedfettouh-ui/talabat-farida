<div>
    <h1 tabindex="-1">{{ __('admin.customers.title') }}</h1>
    <div class="ptools">
        <label class="psearch">
            <span class="sr">{{ __('admin.search') }}</span>
            <input class="input" type="search" dir="ltr" wire:model.live.debounce.400ms="q" placeholder="{{ __('admin.customers.search') }}">
        </label>
    </div>
    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.customers.email') }}</th>
                    <th>{{ __('admin.customers.name') }}</th>
                    <th>{{ __('admin.customers.phone') }}</th>
                    <th>{{ __('admin.customers.registered') }}</th>
                    <th>{{ __('admin.customers.addresses') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $c)
                    <tr wire:key="cu-{{ $c->id }}">
                        <td><a class="link" href="{{ route('admin.customers.show', $c) }}"><bdi>{{ $c->email ?? $c->phone }}</bdi></a></td>
                        <td>{{ $c->name ?? '—' }}</td>
                        <td><bdi class="num">{{ $c->phone ?? '—' }}</bdi></td>
                        <td class="num">{{ $c->created_at->display()->format('Y-m-d') }}</td>
                        <td class="num">{{ $c->addresses_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>
