@php($S = \App\Enums\ProductStatus::class)
<div>
    <p class="crumbs"><a class="link" href="{{ route('merchant.products') }}">{{ __('merchant.products.title') }}</a></p>
    <div class="phead">
        <h1 tabindex="-1">{{ $product->name }}</h1>
        <span class="pbadge {{ $product->status->value }}">{{ __('admin.product_status.'.$product->status->value) }}</span>
    </div>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    @if ($product->rejection_reason && in_array($product->status, [$S::Rejected, $S::Suspended], true))
        <p class="preason"><strong>{{ __('admin.reason') }}:</strong> {{ $product->rejection_reason }}</p>
    @endif

    @if ($product->pendingRevision)
        <p class="note">{{ __('merchant.products.edit_waiting', ['date' => $product->pendingRevision->updated_at->display()->format('Y-m-d')]) }}</p>
    @elseif ($lastRejected)
        <p class="preason"><strong>{{ __('merchant.products.edit_rejected') }}:</strong> {{ $lastRejected->rejection_reason }}</p>
    @endif

    {{-- Buttons for the current status (part 3.3). --}}
    <div class="pactions">
        @if ($product->status === $S::Suspended)
            <p class="note">{{ __('merchant.products.suspended_note') }}</p>
        @else
            <a class="btn" href="{{ route('merchant.products.edit', $product) }}">{{ $product->status === $S::Rejected ? __('merchant.products.resend') : __('merchant.products.edit') }}</a>
        @endif
        @if ($product->pendingRevision)
            <button class="btn line" type="button" wire:click="withdraw" data-confirm="{{ __('merchant.products.withdraw_confirm') }}">{{ __('merchant.products.withdraw') }}</button>
        @endif
        <button class="btn line danger" type="button" wire:click="delete" data-confirm-danger data-confirm-yes="{{ __('confirm.delete') }}" data-confirm="{{ __('merchant.products.delete_confirm', ['name' => $product->name]) }}">{{ __('merchant.products.delete') }}</button>
    </div>

    <section class="pbox">
        <dl class="pdl">
            <div><dt>{{ __('admin.commission') }}</dt><dd>{{ $product->commission_type ? \App\Admin\Commission::text($product->commission_type, $product->commission_value) : '—' }}</dd></div>
            <div><dt>{{ __('admin.date') }}</dt><dd class="num">{{ $product->created_at->display()->format('Y-m-d') }}</dd></div>
        </dl>
    </section>

    @include('livewire.admin.partials.product-details', ['product' => $product, 'stockRoute' => 'merchant.stock'])
</div>
