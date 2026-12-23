<div>
    <p class="crumbs"><a class="link" href="{{ route('admin.products') }}">{{ __('admin.products.title') }}</a></p>
    <div class="phead">
        <h1 tabindex="-1">{{ $product->name }}</h1>
        <span class="pbadge {{ $product->status->value }}">{{ __('admin.product_status.'.$product->status->value) }}</span>
    </div>
    <p class="muted">{{ __('admin.products.merchant') }}: <a class="link" href="{{ route('admin.merchants.show', $product->merchant) }}">{{ $product->merchant->trade_name }}</a></p>

    @error('state') <p class="error" role="alert">{{ $message }}</p> @enderror

    @if ($product->status === $S::Approved && $product->merchant->status !== \App\Enums\MerchantStatus::Approved)
        <p class="note">{{ __('admin.products.hidden_note', ['status' => __('admin.merchant_status.'.$product->merchant->status->value)]) }}</p>
    @endif

    @if ($product->pendingRevision)
        <p class="note">{{ __('admin.products.pending_edit') }} <a class="link" href="{{ route('admin.products.revision', $product) }}">{{ __('admin.products.pending_edit_link') }}</a></p>
    @endif

    @if ($product->rejection_reason && in_array($product->status, [$S::Rejected, $S::Suspended], true))
        <p class="preason"><strong>{{ __('admin.reason') }}:</strong> {{ $product->rejection_reason }}</p>
    @endif

    @if (in_array($product->status, [$S::Pending, $S::Approved, $S::Suspended], true))
        <section class="pbox">
            @include('livewire.admin.partials.commission')
            <div class="pactions">
                @if ($product->status === $S::Pending)
                    <button class="btn" type="button" wire:click="approve" data-confirm="{{ __('confirm.product_approve') }}" wire:loading.attr="disabled">{{ __('admin.products.approve') }}</button>
                    <button class="btn line danger" type="button" wire:click="ask('reject')">{{ __('admin.products.reject') }}</button>
                @else
                    @may('money')
                        <button class="btn" type="button" wire:click="saveCommission" data-confirm="{{ __('confirm.save') }}" wire:loading.attr="disabled">{{ __('admin.commission_save') }}</button>
                    @endmay
                    @if ($product->pendingRevision)
                        <button class="btn line" type="button" disabled>{{ __('admin.products.edit') }}</button>
                    @else
                        <a class="btn line" href="{{ route('admin.products.edit', $product) }}">{{ __('admin.products.edit') }}</a>
                    @endif
                    @if ($product->status === $S::Approved)
                        <button class="btn line danger" type="button" wire:click="ask('suspend')">{{ __('admin.products.suspend') }}</button>
                    @else
                        <button class="btn" type="button" wire:click="reactivate" data-confirm="{{ __('confirm.product_reactivate') }}" wire:loading.attr="disabled">{{ __('admin.products.reactivate') }}</button>
                    @endif
                @endif
            </div>
        </section>
    @else
        <p class="note">{{ __('admin.products.rejected_note') }}</p>
    @endif

    @if ($asking)
        @include('livewire.admin.partials.reason', ['title' => __('admin.products.'.$asking.'_title'), 'button' => __('admin.products.'.$asking)])
    @endif

    @include('livewire.admin.partials.product-details', ['stockRoute' => 'admin.stock'])
</div>
