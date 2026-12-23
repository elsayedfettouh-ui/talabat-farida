<div>
    <h1 tabindex="-1">{{ __('admin.logs.title') }}</h1>
    <div class="ptools pfilters">
        <label>
            <span class="sr">{{ __('admin.logs.admin') }}</span>
            <select class="input" wire:model.live="admin">
                <option value="">{{ __('admin.logs.all_admins') }}</option>
                @foreach ($admins as $a)
                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="sr">{{ __('admin.logs.action') }}</span>
            <select class="input" wire:model.live="group">
                <option value="">{{ __('admin.logs.all_actions') }}</option>
                @foreach (__('admin.logs.groups') as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('admin.logs.from') }} <input class="input" type="date" wire:model.live="from"></label>
        <label>{{ __('admin.logs.to') }} <input class="input" type="date" wire:model.live="to"></label>
    </div>

    <div class="ptable" wire:loading.class="loading">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.logs.time') }}</th>
                    <th>{{ __('admin.logs.admin') }}</th>
                    <th>{{ __('admin.logs.action') }}</th>
                    <th>{{ __('admin.logs.subject') }}</th>
                    <th>{{ __('admin.logs.details') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    @php
                        $link = match ($log->subject_type) {
                            'merchant' => route('admin.merchants.show', $log->subject_id),
                            'product' => str_starts_with($log->action, 'store_product.') ? route('admin.store.products') : route('admin.products.show', $log->subject_id),
                            'category' => route('admin.categories'),
                            'coupon' => route('admin.coupons'),
                            'setting' => route('admin.settings'),
                            'content' => route('admin.content'),
                            'order' => route('admin.orders.show', $log->subject_id),
                            'staff' => route('admin.staff'),
                            default => null,
                        };
                    @endphp
                    <tr wire:key="l-{{ $log->id }}">
                        <td class="num nowrap">{{ $log->created_at->display()->format('Y-m-d H:i') }}</td>
                        <td>{{ $log->admin->name }}</td>
                        <td>{{ __('admin.logs.actions')[$log->action] ?? $log->action }}</td>
                        <td class="nowrap">
                            @if ($log->subject_type)
                                @if ($link)<a class="link" href="{{ $link }}">@endif{{ __('admin.logs.subjects.'.$log->subject_type) }}@if ($log->subject_id) <span class="num">#{{ $log->subject_id }}</span>@endif @if ($link)</a>@endif
                            @endif
                        </td>
                        <td>
                            <ul class="plogchanges">
                                @foreach ($log->changes ?? [] as $field => [$old, $new])
                                    <li><strong>{{ $field }}:</strong> <span class="old">{{ is_scalar($old) ? $old : '—' }}</span> ← <span class="new">{{ is_scalar($new) ? $new : '—' }}</span></li>
                                @endforeach
                                @if ($log->reason)
                                    <li><strong>{{ __('admin.reason') }}:</strong> {{ $log->reason }}</li>
                                @endif
                            </ul>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">{{ __('admin.none') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
