<div>
    <div class="phead">
        <h1 tabindex="-1">{{ __('merchant.staff.title') }}</h1>
        <a class="btn" href="{{ route('merchant.staff.create') }}">{{ __('merchant.staff.new') }}</a>
    </div>

    <div class="ptable">
        <table>
            <thead>
                <tr>
                    <th>{{ __('merchant.staff.name') }}</th>
                    <th>{{ __('merchant.staff.email') }}</th>
                    <th>{{ __('merchant.staff.phone') }}</th>
                    <th>{{ __('merchant.staff.permissions') }}</th>
                    <th>{{ __('merchant.staff.added') }}</th>
                    <th><span class="sr">{{ __('merchant.staff.delete') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $s)
                    <tr wire:key="s-{{ $s->id }}">
                        <td><a class="link" href="{{ route('merchant.staff.edit', $s) }}">{{ $s->name }}</a></td>
                        <td><bdi>{{ $s->email }}</bdi></td>
                        <td><bdi class="num">{{ $s->phone }}</bdi></td>
                        <td>{{ collect($s->permissions ?? [])->map(fn ($p) => __('admin.permissions.'.$p))->implode('، ') }}</td>
                        <td class="num">{{ $s->created_at->display()->format('Y-m-d') }}</td>
                        <td><button class="btn line small" type="button" wire:click="delete({{ $s->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('merchant.staff.delete_confirm', ['name' => $s->name]) }}">{{ __('merchant.staff.delete') }}</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('merchant.staff.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
