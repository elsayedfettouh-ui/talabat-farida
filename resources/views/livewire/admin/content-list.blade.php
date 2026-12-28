{{-- The editable store texts (docs/15-pre-launch.md, part 13.3). --}}
<div>
    <h1 tabindex="-1">{{ __('admin.content.title') }}</h1>
    <p class="muted small">{{ __('admin.content.hint') }}</p>

    @foreach ($groups as $heading => $keys)
    @if ($heading !== '')
        <h2 style="margin-block:var(--s6) var(--s3)">{{ $heading }}</h2>
        <p class="muted small">{{ __('admin.content.english_hint') }}</p>
    @endif
    <div class="ptable">
        <table>
            <thead>
                <tr>
                    <th>{{ __('admin.content.page') }}</th>
                    <th>{{ __('admin.content.version') }}</th>
                    <th>{{ __('admin.content.saved_at') }}</th>
                    <th>{{ __('admin.content.saved_by') }}</th>
                    <th><span class="sr">{{ __('admin.content.edit') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($keys as $key)
                    @php($row = $latest[$key] ?? null)
                    <tr wire:key="c-{{ $key }}">
                        <td>{{ __('admin.content.pages.'.\App\Content\Content::page($key)) }}</td>
                        <td class="num">{{ $row?->version ?? 1 }}</td>
                        <td class="num nowrap">{{ $row?->created_at?->display()->format('Y-m-d H:i') ?? '—' }}</td>
                        <td>{{ $row?->admin?->name ?? __('admin.content.first') }}</td>
                        <td class="nowrap"><a class="link" href="{{ route('admin.content.edit', $key) }}">{{ __('admin.content.edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endforeach
</div>
