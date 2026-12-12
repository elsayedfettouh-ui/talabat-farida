{{--
    The Excel and print buttons of a report, statement or item card (docs/16-reports.md, part 3),
    and the line the printed page shows over the table. $export: the Excel address; $printTitle: that line.
--}}
<div class="report-tools noprint">
    <a class="btn line" href="{{ $export }}">{{ __('panel.report.excel') }}</a>
    <button class="btn line" type="button" onclick="window.print()">{{ __('panel.report.print') }}</button>
</div>
<p class="print-only"><strong>{{ $printTitle }}</strong></p>
