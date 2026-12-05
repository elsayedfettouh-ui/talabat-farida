@props(['status'])
{{-- An order or shipment status in the panels (docs/06-orders.md, part 2). --}}
<span class="pbadge o-{{ $status->value }}">{{ $status->label() }}</span>
