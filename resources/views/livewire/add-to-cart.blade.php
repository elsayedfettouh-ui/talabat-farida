<button class="btn" type="button" wire:click="add" wire:loading.attr="disabled" aria-label="{{ __('store.card.add_label', ['name' => $product?->name]) }}">{{ __('store.card.add') }}</button>
