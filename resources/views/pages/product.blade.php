@extends('layouts.app')

@section('title', $product->name)
@section('description', mb_substr($product->description, 0, 155))
@push('head')
    {{-- The price and the start of the description (D-358). --}}
    <x-share-tags :title="$product->name" :image="\App\Support\ShareImage::product($product->sharePath)"
        :description="\Illuminate\Support\Str::limit($product->price.' '.\App\Support\Currency::symbol().' · '.\Illuminate\Support\Str::squish($product->description), 154, '…')" />
    {{-- Product data for search engines (docs/15-pre-launch.md, part 27). --}}
    <script type="application/ld+json">{!! \App\Support\ProductSchema::json($product) !!}</script>
@endpush

{{-- The floating WhatsApp button asks about this product, with its link (docs/15-pre-launch.md, part 17.5). --}}
@php($whatsappText = \App\Content\Content::whatsappProduct($product->name, url()->current()))

@section('content')
    @php($categoryUrl = $category ? url('/c/'.$category->slug) : null)
    @php($variants = $product->variants ? array_map(fn ($v) => ['sku' => $v->sku, 'label' => $v->label, 'price' => $v->price, 'was' => $v->comparePrice, 'off' => $v->discount, 'qty' => $v->qty, 'values' => $v->values], $product->variants) : [['sku' => $product->sku, 'label' => null, 'price' => $product->price, 'was' => $product->comparePrice, 'off' => $product->discount, 'qty' => $product->qty, 'values' => []]])
    @php($chosenValues = collect($product->variants)->firstWhere('sku', $product->sku)?->values ?? [])
    <main class="wrap">
        <x-breadcrumb :items="array_values(array_filter([$category ? [$category->name, $categoryUrl] : null, [$product->name, null]]))" />

        {{-- The variant is picked on the page and kept in ?sku= (docs/06-orders.md, part 8, D-132). --}}
        <div @class(['pd', 'off' => ! $product->inStock() && ! $product->onRequest()])
            x-data="{
                variants: @js($variants),
                chosen: @js($chosenValues),
                get sel() { return this.variants.find(v => v.values.length === this.chosen.length && v.values.every((id, i) => id === this.chosen[i])) ?? null },
                pick(i, id) {
                    this.chosen[i] = id;
                    if (this.sel) { const u = new URL(location.href); u.searchParams.set('sku', this.sel.sku); history.replaceState(null, '', u); }
                },
                stocked(i, id) {
                    return this.variants.some(v => v.qty > 0 && v.values[i] === id && v.values.every((other, j) => j === i || other === this.chosen[j]));
                },
                {{-- Sold, in stock or not: one that ran out can be picked, to ask for it (part 48). --}}
                made(i, id) {
                    return this.variants.some(v => v.values[i] === id && v.values.every((other, j) => j === i || other === this.chosen[j]));
                },
            }">
            @if ($product->images)
                <div class="gallery" x-data="{ i: 0 }">
                    <div class="pic">
                        @foreach ($product->images as $n => $src)
                            <img src="{{ $src }}" alt="{{ $n === 0 ? $product->name : __('store.product.image_alt', ['name' => $product->name, 'n' => $n + 1]) }}" x-show="i === {{ $n }}" @if ($n > 0) style="display:none" loading="lazy" @endif>
                        @endforeach
                        {{-- Top left of the picture (docs/15-pre-launch.md, part 44). --}}
                        @if ($product->fromGulf)
                            <x-gulf-badge class="pdgulf" />
                        @endif
                    </div>
                    @if (count($product->images) > 1)
                        <ul class="gthumbs">
                            @foreach ($product->thumbs() as $n => $src)
                                <li><button type="button" @click="i = {{ $n }}" :aria-pressed="i === {{ $n }}" aria-label="{{ __('store.product.image', ['n' => $n + 1]) }}"><img src="{{ $src }}" alt="" loading="lazy"></button></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @else
                <div class="pic"><x-art :name="$product->art" />@if ($product->fromGulf)<x-gulf-badge class="pdgulf" />@endif</div>
            @endif
            <div class="pd-info">
                {{-- The brand above the name (docs/15-pre-launch.md, part 45, D-529). --}}
                @if ($product->brand)
                    <x-product-brand :name="$product->brand" />
                @endif
                <h1>{{ $product->name }}</h1>
                @if ($product->ratingCount)
                    <a class="pdrate" href="#ratings"><x-stars :value="$product->ratingTenths" :count="$product->ratingCount" /></a>
                @endif
                {{-- The market price is only on products without choices, so the page never switches between the two (part 56, D-543). --}}
                @php($offText = $product->market ? 'store.market.off' : 'store.discount')
                <p class="pdprice">
                    <span class="price num"><span x-text="sel ? sel.price : '—'">{{ $product->price }}</span> <small class="cur">{{ \App\Support\Currency::symbol() }}</small></span>
                    {{-- The price before the discount and the percent off follow the chosen variant (D-242, D-243). --}}
                    <del class="was" x-show="sel && sel.was" @unless ($product->comparePrice) style="display:none" @endunless><span @class(['sr' => ! $product->market, 'mkt' => $product->market])>{{ __($product->market ? 'store.market.price' : 'store.was') }}</span> <span class="price num"><span x-text="sel ? sel.was : ''">{{ $product->comparePrice }}</span> <small class="cur">{{ \App\Support\Currency::symbol() }}</small></span></del>
                    <span class="disc num" x-show="sel && sel.off" @unless ($product->discount) style="display:none" @endunless x-text="sel && sel.off ? @js(__($offText, ['n' => '__N__'])).replace('__N__', sel.off) : ''">{{ $product->discount ? __($offText, ['n' => $product->discount]) : '' }}</span>
                    @if ($product->taxed)
                        <small class="from">{{ __('store.product.tax_included') }}</small>
                    @endif
                </p>
                @if ($product->market)
                    <p class="mktnote">{{ __('store.market.note') }}</p>
                @endif

                @if ($product->hasChoices())
                    @foreach ($product->options as $i => $option)
                        <fieldset class="vpick">
                            <legend>{{ $option['name'] }}</legend>
                            @foreach ($option['values'] as $value)
                                <button type="button" class="chip" x-on:click="pick({{ $i }}, {{ $value['id'] }})"
                                    x-bind:aria-pressed="chosen[{{ $i }}] === {{ $value['id'] }}"
                                    x-bind:class="{ dim: ! stocked({{ $i }}, {{ $value['id'] }}) }" x-bind:disabled="! made({{ $i }}, {{ $value['id'] }})"
                                    aria-pressed="{{ ($chosenValues[$i] ?? null) === $value['id'] ? 'true' : 'false' }}">{{ $value['value'] }}</button>
                            @endforeach
                        </fieldset>
                    @endforeach
                @endif

                {{-- A store product that ran out may be sold on request (docs/15-pre-launch.md, part 58.7, D-551). --}}
                @php($byRequest = $product->id && $product->requestDays !== null)
                @if ($byRequest)
                    @php($onRequestText = __('special.product.stock', ['days' => $product->requestDays]))
                    <p class="stock" @unless ($product->inStock()) style="color:inherit" @endunless x-bind:style="{ color: sel && sel.qty > 0 ? '' : 'inherit' }"
                        x-text="sel && sel.qty > 0 ? @js(__('store.product.in_stock')) : @js($onRequestText)">{{ $product->inStock() ? __('store.product.in_stock') : $onRequestText }}</p>
                @else
                <p @class(['stock', 'no' => ! $product->inStock()]) x-bind:class="{ no: ! sel || sel.qty < 1 }"
                    x-text="sel && sel.qty > 0 ? @js(__('store.product.in_stock')) : @js(__('store.product.out_of_stock'))">{{ $product->inStock() ? __('store.product.in_stock') : __('store.product.out_of_stock') }}</p>
                @endif
                <p class="desc pre"{!! \App\Support\Language::auto() !!}>{{ $product->description }}</p>

                {{-- The cart button for a variant in stock, "tell me when it is back" for one that ran out (docs/15-pre-launch.md, part 48, D-533). --}}
                @if (collect($variants)->contains(fn ($v) => $v['qty'] > 0))
                    <div x-show="! sel || sel.qty > 0" @unless ($product->inStock()) style="display:none" @endunless>
                        <livewire:add-to-cart :sku="$product->sku" stepper />
                    </div>
                @endif
                @if ($byRequest && collect($variants)->contains(fn ($v) => $v['qty'] < 1))
                    <div id="request" x-show="sel && sel.qty < 1" style="scroll-margin-block-start:220px;@if ($product->inStock()) display:none @endif">
                        <livewire:request-product :sku="$product->sku" />
                    </div>
                @elseif ($product->id && collect($variants)->contains(fn ($v) => $v['qty'] < 1))
                    <div id="notify" x-show="sel && sel.qty < 1" style="scroll-margin-block-start:220px;@if ($product->inStock()) display:none @endif">
                        <livewire:back-in-stock :sku="$product->sku" />
                    </div>
                @elseif (! $product->inStock())
                    <div class="buyrow"><button class="btn hot" type="button" disabled>{{ __('store.card.out') }}</button></div>
                @endif
                @if ($product->id)
                    <x-wish :id="$product->id" :name="$product->name" line />
                @endif

                {{-- Payment, shipping and returns next to the button, in the store's existing words (docs/17-redesign.md, part 10, F16). --}}
                @php($services = \App\Content\Content::services())
                {{-- On request the deposit and the time are other than the store's usual ones, so these lines say so. --}}
                <ul class="assure">
                    @if ($byRequest)
                        <li x-show="sel && sel.qty < 1" @if ($product->inStock()) style="display:none" @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg><span><strong>{{ __('special.product.pay') }}:</strong> {{ __('special.product.pay_text', ['percent' => \App\Orders\SpecialRequests::percent()]) }}</span></li>
                        <li x-show="sel && sel.qty < 1" @if ($product->inStock()) style="display:none" @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 6h12v10H2zM14 9h4l4 4v3h-8z"/><circle cx="6.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/></svg><span><strong>{{ __('special.product.delivery') }}:</strong> {{ \App\Orders\SpecialRequests::deliveryText($product) }}</span></li>
                    @endif
                    <li @if ($byRequest) x-show="! sel || sel.qty > 0" @unless ($product->inStock()) style="display:none" @endunless @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg><span><strong>{{ $services[1][0] }}:</strong> {{ $services[1][1] }}</span></li>
                    <li @if ($byRequest) x-show="! sel || sel.qty > 0" @unless ($product->inStock()) style="display:none" @endunless @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 6h12v10H2zM14 9h4l4 4v3h-8z"/><circle cx="6.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/></svg><livewire:shipping-estimate :taxed="$product->taxed" :product-id="$product->id ?: null" /></li>
                    @if ($byRequest)
                        <li x-show="sel && sel.qty < 1" @if ($product->inStock()) style="display:none" @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h11a5 5 0 0 1 0 10H8"/><path d="m8 6-4 4 4 4"/></svg><span><strong>{{ __('special.policy.label') }}:</strong> {{ __('special.policy.short', \App\Orders\SpecialRefund::numbers()) }} <a class="link" href="{{ route('request') }}#cancel">{{ __('special.policy.more') }}</a></span></li>
                    @endif
                    <li @if ($byRequest) x-show="! sel || sel.qty > 0" @unless ($product->inStock()) style="display:none" @endunless @endif><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10h11a5 5 0 0 1 0 10H8"/><path d="m8 6-4 4 4 4"/></svg><span><strong>{{ $services[2][0] }}:</strong> {{ $services[2][1] }}</span></li>
                </ul>

                <dl class="spec">
                    @if ($product->brand)
                        <div><dt>{{ __('store.product.brand') }}</dt><dd><bdi>{{ $product->brand }}</bdi></dd></div>
                    @endif
                    <div><dt>{{ __('store.product.sku') }}</dt><dd><bdi x-text="sel ? sel.sku : '—'">{{ $product->sku }}</bdi></dd></div>
                    @if ($category)
                        <div><dt>{{ __('store.product.category') }}</dt><dd><a class="link" href="{{ $categoryUrl }}">{{ $category->name }}</a></dd></div>
                    @endif
                </dl>
            </div>
        </div>

        @if ($ratings->isNotEmpty())
            <section class="block" id="ratings" aria-labelledby="ratings-title">
                <div class="head"><h2 id="ratings-title">{{ __('ratings.heading') }}</h2><x-stars :value="$product->ratingTenths" :count="$product->ratingCount" /></div>
                <ul class="rlist">
                    @foreach ($ratings as $r)
                        <li>
                            <div class="rtop"><x-stars :value="$r->stars * 10" /> <strong><bdi>{{ $r->name ?? __('ratings.buyer') }}</bdi></strong> <span class="small muted">{{ __('ratings.bought') }}</span> <span class="small muted num">{{ $r->created_at->display()->format('Y/m/d') }}</span></div>
                            @if ($r->comment)<p dir="auto">{{ $r->comment }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($related)
            <section class="block">
                <div class="head"><h2>{{ __('store.product.others') }}</h2></div>
                <x-product-grid :products="$related" />
            </section>
        @endif
    </main>
@endsection
