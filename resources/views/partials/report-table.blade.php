{{-- A table from App\Reports\Tables ($table), its cells from App\Reports\Cell (docs/16-reports.md). --}}
<div class="ptable report" wire:loading.class="loading">
    <table>
        <thead><tr>
            @foreach ($table['headings'] as $heading)<th>{{ $heading }}</th>@endforeach
        </tr></thead>
        <tbody>
            @forelse ($table['rows'] as $i => $cells)
                <tr wire:key="row-{{ $i }}">
                    @foreach ($cells as $cell)
                        <td @class(['num' => in_array($cell['t'], ['num', 'pct'], true), 'nowrap' => $cell['t'] === 'money'])>@include('partials.report-cell')</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($table['headings']) }}" class="muted">{{ __('admin.none') }}</td></tr>
            @endforelse
        </tbody>
        @if ($table['foot'])
            <tfoot><tr>
                @foreach ($table['foot'] as $cell)
                    <th @class(['num' => in_array($cell['t'], ['num', 'pct'], true), 'nowrap' => $cell['t'] === 'money'])>@include('partials.report-cell')</th>
                @endforeach
            </tr></tfoot>
        @endif
    </table>
</div>
