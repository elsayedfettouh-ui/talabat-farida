@props(['status'])
{{-- An order or shipment status in the panels (docs/06-orders.md, part 2). --}}
{{-- "Ready" waits for the store like "new" and "confirmed"; its colour is here because public/build is not in git (part 50). --}}
<span class="pbadge o-{{ $status->value }}" @if ($status === \App\Enums\MerchantOrderStatus::Ready) style="background:var(--tag);border-color:var(--tag)" @endif>{{ $status->label() }}</span>
