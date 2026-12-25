{{-- A product's brand above its name on the product page (docs/15-pre-launch.md, part 45, D-529): a quiet outlined tag, since
     yellow is kept for the price (DESIGN.md). Its few styles are inline, so it needs no new public/build. --}}
@props(['name'])
<p style="margin:0 0 8px"><span style="display:inline-flex;align-items:center;gap:8px;max-width:100%;padding:4px 14px;border:1px solid var(--line);border-radius:999px;background:var(--panel);font-size:14px;line-height:1.7"><span class="muted">{{ __('store.product.brand') }}</span><bdi style="color:var(--ink);font-weight:700;font-size:15px;overflow-wrap:anywhere">{{ $name }}</bdi></span></p>
