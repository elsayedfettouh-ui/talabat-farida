{{-- What a data change request changes: current against requested ($request, $merchant). --}}
<div class="ptable">
    <table class="pdiff">
        <thead>
            <tr>
                <th>{{ __('admin.revision.field') }}</th>
                <th>{{ __('merchant.changes.current') }}</th>
                <th>{{ __('merchant.changes.requested') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($request->rows($merchant) as $row)
                <tr>
                    <th scope="row">{{ $row['label'] }}</th>
                    <td class="old"><bdi>{{ $row['old'] ?? '—' }}</bdi></td>
                    <td class="new"><bdi>{{ $row['new'] ?? '—' }}</bdi></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
