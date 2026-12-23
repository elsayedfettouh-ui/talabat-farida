@php($S = \App\Enums\MerchantStatus::class)
<div>
    <p class="crumbs"><a class="link" href="{{ route('admin.merchants', ['status' => $merchant->status->value]) }}">{{ __('admin.merchants.title') }}</a></p>
    <div class="phead">
        <h1 tabindex="-1">{{ $merchant->trade_name }}</h1>
        <span class="pbadge {{ $merchant->status->value }}">{{ __('admin.merchant_status.'.$merchant->status->value) }}</span>
    </div>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    {{-- Buttons for the current status (part 2.3). --}}
    <div class="pactions">
        @if ($merchant->status === $S::Pending)
            <button class="btn" type="button" wire:click="approve" data-confirm="{{ __('confirm.merchant_approve') }}" wire:loading.attr="disabled">{{ __('admin.merchants.approve') }}</button>
            <button class="btn line danger" type="button" wire:click="ask('reject')">{{ __('admin.merchants.reject') }}</button>
        @elseif ($merchant->status === $S::Approved)
            <button class="btn line danger" type="button" wire:click="ask('suspend')">{{ __('admin.merchants.suspend') }}</button>
        @elseif ($merchant->status === $S::Suspended)
            <button class="btn" type="button" wire:click="reactivate" data-confirm="{{ __('confirm.merchant_reactivate') }}" wire:loading.attr="disabled">{{ __('admin.merchants.reactivate') }}</button>
        @else
            <p class="note">{{ __('admin.merchants.rejected_note') }}</p>
        @endif
    </div>

    @if ($merchant->rejection_reason && in_array($merchant->status, [$S::Rejected, $S::Suspended], true))
        <p class="preason"><strong>{{ __('admin.reason') }}:</strong> {{ $merchant->rejection_reason }}</p>
    @endif

    @if (in_array($asking, ['reject', 'suspend'], true))
        @include('livewire.admin.partials.reason', ['title' => __('admin.merchants.'.$asking.'_title'), 'button' => __('admin.merchants.'.$asking)])
    @endif

    {{-- A request to change sensitive data (docs/13-merchant.md, part 4, D-116). --}}
    @if ($change)
        <section class="pbox pchange">
            <h2>{{ __('admin.changes.title') }}</h2>
            <p class="muted">{{ __('admin.changes.by', ['name' => $change->merchantUser?->name ?? '—', 'date' => $change->updated_at->display()->format('Y-m-d H:i')]) }}</p>
            @include('livewire.merchant.partials.change-rows', ['request' => $change, 'merchant' => $merchant])
            @if ($change->documents)
                <ul class="plist">
                    @foreach ($change->documents as $d)
                        <li>
                            <span>{{ __('admin.documents.'.$d['type']) }}: <bdi>{{ $d['original_name'] }}</bdi></span>
                            <a class="link" href="{{ route('admin.merchants.change-document', [$merchant, $change, $d['type']]) }}" target="_blank" rel="noopener">{{ __('admin.open') }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="pactions">
                <button class="btn" type="button" wire:click="approveChange" data-confirm="{{ __('confirm.change_approve') }}" wire:loading.attr="disabled">{{ __('admin.changes.approve') }}</button>
                <button class="btn line danger" type="button" wire:click="ask('rejectChange')">{{ __('admin.changes.reject') }}</button>
            </div>
            @if ($asking === 'rejectChange')
                @include('livewire.admin.partials.reason', ['title' => __('admin.changes.reject_title'), 'button' => __('admin.changes.reject')])
            @endif
        </section>
    @endif

    <section class="pbox">
        <h2>{{ __('admin.merchants.data') }}</h2>
        <dl class="pdl">
            <div><dt>{{ __('admin.merchants.trade_name') }}</dt><dd>{{ $merchant->trade_name }}</dd></div>
            <div><dt>{{ __('admin.merchants.contact_name') }}</dt><dd>{{ $merchant->contact_name }}</dd></div>
            <div><dt>{{ __('admin.merchants.phone') }}</dt><dd><bdi class="num">{{ $merchant->phone }}</bdi></dd></div>
            <div><dt>{{ __('admin.merchants.email') }}</dt><dd><bdi>{{ $merchant->email }}</bdi></dd></div>
            <div><dt>{{ __('admin.merchants.cr_number') }}</dt><dd><bdi class="num">{{ $merchant->cr_number }}</bdi></dd></div>
            <div><dt>{{ __('admin.merchants.iban') }}</dt><dd><bdi class="num">{{ $merchant->iban }}</bdi></dd></div>
            <div><dt>{{ __('admin.merchants.tax') }}</dt><dd>{{ $merchant->tax_enabled ? __('admin.merchants.tax_on') : __('admin.merchants.tax_off') }}</dd></div>
            @if ($merchant->vat_number)
                <div><dt>{{ __('admin.merchants.vat_number') }}</dt><dd><bdi class="num">{{ $merchant->vat_number }}</bdi></dd></div>
            @endif
            <div><dt>{{ __('admin.merchants.city') }}</dt><dd>{{ $merchant->city }}</dd></div>
            <div><dt>{{ __('admin.merchants.registered') }}</dt><dd class="num">{{ $merchant->created_at->display()->format('Y-m-d') }}</dd></div>
            @if ($merchant->approved_at)
                <div><dt>{{ __('admin.merchants.approved_at') }}</dt><dd class="num">{{ $merchant->approved_at->display()->format('Y-m-d') }}</dd></div>
            @endif
            {{-- docs/15-pre-launch.md, part 10.3; stores from before the terms show that instead of a time. --}}
            <div><dt>{{ __('terms.accepted_at') }}</dt><dd @class(['num' => $merchant->terms_accepted_at])>{{ $merchant->terms_accepted_at?->display()->format('Y-m-d H:i') ?? __('terms.not_accepted') }}</dd></div>
            {{-- Which version of the terms of sale (docs/15-pre-launch.md, part 13.4, D-336). --}}
            <div><dt>{{ __('terms.version') }}</dt><dd>{{ $merchant->terms_version ? __('terms.version_n', ['n' => $merchant->terms_version]) : '—' }}</dd></div>
        </dl>
    </section>

    <section class="pbox">
        <h2>{{ __('admin.merchants.files') }}</h2>
        <ul class="plist">
            @foreach ($documents as $d)
                <li>
                    <span>{{ __('admin.documents.'.$d->type->value) }}: <bdi>{{ $d->original_name }}</bdi> <small class="muted num">{{ __('admin.merchants.size_kb', ['kb' => max(1, (int) round($d->size / 1024))]) }}</small></span>
                    <a class="link" href="{{ route('admin.merchants.document', [$merchant, $d->type->value]) }}" target="_blank" rel="noopener">{{ __('admin.open') }}</a>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="pbox">
        <h2>{{ __('admin.merchants.staff') }}</h2>
        <ul class="plist">
            @foreach ($users as $u)
                <li>
                    <span>{{ $u->name }} — <bdi>{{ $u->email }}</bdi> — <bdi class="num">{{ $u->phone }}</bdi></span>
                    <small class="muted">
                        @if ($u->is_primary)
                            {{ __('admin.merchants.staff_primary') }}
                        @else
                            {{ __('admin.merchants.permissions') }}: {{ collect($u->permissions ?? [])->map(fn ($p) => __('admin.permissions.'.$p))->implode('، ') }}
                        @endif
                    </small>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Its own shipping prices, read only (docs/14-egypt.md, part 5.1, D-511). --}}
    <section class="pbox">
        <h2>{{ __('merchant.shipping.title') }}</h2>
        @if ($rates)
            <div class="ptable">
                <table>
                    <thead><tr><th>{{ __('admin.shipping.name') }}</th><th>{{ __('admin.shipping.fee') }}</th><th>{{ __('admin.shipping.extra') }}</th><th>{{ __('admin.shipping.days') }}</th></tr></thead>
                    <tbody>
                        @foreach ($rates as ['name' => $name, 'rate' => $rate])
                            <tr>
                                <td>{{ $name }}</td>
                                @if ($rate->delivers)
                                    <td class="num"><x-price :amount="\App\Support\Money::format($rate->feeMinor)" /></td>
                                    <td class="num"><x-price :amount="\App\Support\Money::format($rate->extraKgMinor)" /></td>
                                    <td>{{ $rate->days ?? '—' }}</td>
                                @else
                                    <td colspan="3" class="muted">{{ __('admin.merchants.no_delivery') }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="muted small">{{ __('admin.merchants.rates_rest') }}</p>
        @else
            <p class="muted">{{ __('admin.merchants.rates_none') }}</p>
        @endif
    </section>

    <section class="pbox">
        <h2>{{ __('admin.merchants.products') }}</h2>
        <ul class="plist">
            @foreach (['pending' => 'new', 'approved' => 'approved', 'rejected' => 'rejected', 'suspended' => 'suspended'] as $status => $tab)
                <li>
                    <span>{{ __('admin.product_status.'.$status) }}</span>
                    <a class="link num" href="{{ route('admin.products', ['tab' => $tab, 'merchant' => $merchant->id]) }}">{{ $products[$status] ?? 0 }}</a>
                </li>
            @endforeach
        </ul>
    </section>
</div>
