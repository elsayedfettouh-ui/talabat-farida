<div>
    {{-- docs/15-pre-launch.md, part 11.1. --}}
    <h1 tabindex="-1">{{ __('import.title') }}</h1>
    <p class="muted small">{{ __('import.intro') }}</p>

    @foreach (\App\Imports\Sheet::TYPES as $type)
        @php($key = 'files.'.$type)
        <section class="pbox" wire:key="card-{{ $type }}" aria-labelledby="h-{{ $type }}">
            <h2 id="h-{{ $type }}">{{ __('import.'.$type.'.title') }}</h2>
            <p class="muted small">{{ __('import.'.$type.'.hint') }}</p>
            <div class="import-actions">
                <a class="btn line" href="{{ route('admin.import.download', $type) }}">{{ __('import.download') }}</a>
                <form wire:submit="importSheet('{{ $type }}')" class="import-upload" novalidate>
                    <label class="sr" for="f-{{ $type }}">{{ __('import.choose', ['name' => __('import.'.$type.'.title')]) }}</label>
                    <input class="input" id="f-{{ $type }}" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" wire:model="{{ $key }}" aria-describedby="e-{{ $type }}" @error($key) aria-invalid="true" @enderror>
                    <button class="btn" type="submit" data-confirm="{{ __('confirm.import') }}" wire:loading.attr="disabled" wire:target="importSheet, {{ $key }}">{{ __('import.upload') }}</button>
                </form>
            </div>
            <span class="error" id="e-{{ $type }}">@error($key){{ $message }}@enderror</span>

            @if ($done === $type && $summary)
                <p class="note" role="status">{{ $summary }}</p>
                @if ($drafts)
                    <p>{{ __('import.drafts') }}</p>
                    <ul class="import-drafts">
                        @foreach ($drafts as $d)
                            <li><a class="link" href="{{ $d['url'] }}">{{ $d['name'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            @endif

            @if ($done === $type && $problems)
                <p class="error" role="alert">{{ __('import.failed') }}</p>
                <div class="ptable">
                    <table>
                        <thead><tr><th>{{ __('import.row') }}</th><th>{{ __('import.column') }}</th><th>{{ __('import.reason') }}</th></tr></thead>
                        <tbody>
                            @foreach ($problems as $p)
                                <tr><td class="num">{{ $p['row'] ?? '—' }}</td><td>{{ $p['column'] ?? '—' }}</td><td>{{ $p['message'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($more)<p class="muted small">{{ __('import.more', ['n' => $more]) }}</p>@endif
            @endif
        </section>
    @endforeach
</div>
