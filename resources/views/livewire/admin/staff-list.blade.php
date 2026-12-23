{{-- The staff accounts of the admin panel (docs/08-admin.md, part 6.1, D-509). --}}
<div>
    <div class="phead">
        <h1 tabindex="-1">{{ __('admin.staff.title') }}</h1>
        <a class="btn" href="{{ route('admin.staff.create') }}">{{ __('admin.staff.new') }}</a>
    </div>

    <div class="ptable">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.staff.name') }}</th>
                    <th>{{ __('admin.status') }}</th>
                    <th>{{ __('admin.staff.email') }}</th>
                    <th>{{ __('admin.staff.permissions') }}</th>
                    <th>{{ __('admin.staff.added') }}</th>
                    <th><span class="sr">{{ __('admin.staff.delete') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $s)
                    <tr wire:key="s-{{ $s->id }}">
                        <td><a class="link" href="{{ route('admin.staff.edit', $s) }}">{{ $s->name }}</a></td>
                        <td><span class="pbadge {{ $s->suspended_at ? 'suspended' : 'approved' }}">{{ __('admin.staff.status.'.($s->suspended_at ? 'suspended' : 'active')) }}</span></td>
                        <td><bdi>{{ $s->email }}</bdi></td>
                        <td>{{ \App\Livewire\Admin\StaffForm::areas($s) }}</td>
                        <td class="num">{{ $s->created_at->display()->format('Y-m-d') }}</td>
                        <td><button class="btn line small" type="button" wire:click="delete({{ $s->id }})" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('admin.staff.delete_confirm', ['name' => $s->name]) }}">{{ __('admin.staff.delete') }}</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">{{ __('admin.staff.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
