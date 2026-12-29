<?php

namespace App\Catalog;

use App\Models\Category as CategoryModel;
use App\Models\Product as ProductModel;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Orders\Pricing;
use App\Orders\Ratings;
use App\Orders\ShippingRates;
use App\Orders\SpecialRequests;
use App\Support\Language;
use App\Support\Money;
use App\Support\ProductPicture;

/**
 * Catalog read from the store tables (docs/03-database.md, D-079).
 * Each product carries its variants; lists show the cheapest one in stock (docs/06-orders.md, part 8).
 * Prices and shipping include tax when the merchant has it on (D-130, D-137).
 * On an English page every text is the English one, or the Arabic one until it is written (docs/15-pre-launch.md, part 54).
 * Real uploads become image URLs; demo paths stay line drawings (docs/08-admin.md, part 7).
 */
final class DbCatalog extends ListCatalog
{
    /** @var array<int, array{0: int, 1: int}> Approved ratings by product id, read once per load. */
    private array $ratings = [];

    /** The time in the settings to bring a product on request, read once per load. */
    private string $requestDays = '';

    protected function load(): array
    {
        $categories = CategoryModel::query()->orderBy('sort_order')->orderBy('id')->get();
        $rate = (string) Setting::read('tax_rate', '0.00');
        $this->ratings = Ratings::summary();
        $this->requestDays = SpecialRequests::days();

        $products = ProductModel::query()
            ->visible()
            ->with(['category', 'merchant', 'images', 'options.values', 'variants.optionValue1', 'variants.optionValue2'])
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->filter(fn (ProductModel $p) => $p->variants->isNotEmpty())
            ->map(fn (ProductModel $p) => $this->product($p, $p->merchant->tax_enabled ? $rate : '0'));

        return [
            'categories' => $categories->map(fn (CategoryModel $c) => new Category($c->slug, $c->shownName(), $c->art, (string) (Language::english() ? $c->name : $c->name_en)))->all(),
            'products' => $products->values()->all(),
        ];
    }

    private function product(ProductModel $p, string $rate): Product
    {
        $variants = $p->variants->map(function (ProductVariant $v) use ($p, $rate) {
            $base = Money::toMinor(Money::fromStored($v->price));
            // The price before the discount shows only when it is above the price (D-242).
            $was = $v->compare_at_price === null ? 0 : Money::toMinor(Money::fromStored($v->compare_at_price));
            $off = $was > $base ? intdiv(($was - $base) * 100, $was) : 0;
            $shown = $base + Pricing::tax($base, $rate);
            // Without a real discount: the market price, when the buyer pays less here (part 56, D-543). It is what
            // buyers pay elsewhere, so it is compared with the price with tax and takes no tax of its own.
            $market = $was > $base || $p->has_variants || $p->market_price === null ? 0 : Money::toMinor(Money::fromStored($p->market_price));
            $isMarket = $market > $shown;
            if ($isMarket) {
                $off = intdiv(($market - $shown) * 100, $market);
            }

            return new Variant(
                sku: $v->sku,
                label: $p->shownLabel($v->label()),
                price: Money::format($shown),
                basePrice: Money::format($base),
                qty: $v->qty,
                values: array_values(array_filter([$v->option_value1_id, $v->option_value2_id])),
                // With tax like the price (D-244); the percent from the prices before tax, rounded down (D-243).
                comparePrice: $isMarket ? Money::format($market) : ($was > $base ? Money::format($was + Pricing::tax($was, $rate)) : null),
                discount: $off >= 1 ? $off : null,
                market: $isMarket,
            );
        })->all();

        // The cheapest variant in stock, or the first one when none is.
        $inStock = array_filter($variants, fn (Variant $v) => $v->qty > 0);
        usort($inStock, fn (Variant $a, Variant $b) => Money::toMinor($a->price) <=> Money::toMinor($b->price));
        $default = $inStock[0] ?? $variants[0];

        $paths = $p->images->pluck('path');

        $product = new Product(
            sku: $default->sku,
            name: $p->shownName(),
            description: $p->shownDescription(),
            price: $default->price,
            qty: $default->qty,
            category: $p->category->slug,
            images: $paths->map(fn ($path) => ProductPicture::url($path))->filter()->values()->all(),
            thumbs: $paths->map(fn ($path) => ProductPicture::smallUrl($path))->filter()->values()->all(),
            sharePath: $paths->first(),
            art: ProductPicture::art($paths->first()) ?? $p->category->art ?? 'basket',
            id: $p->id,
            variants: $variants,
            options: $p->options->map(fn ($o) => [
                'name' => $p->shownOption($o->name),
                'values' => $o->values->map(fn ($v) => ['id' => $v->id, 'value' => $p->shownOption($v->value)])->all(),
            ])->all(),
            merchantId: $p->merchant_id,
            // Integer check, no float: a rate of 0 adds nothing to 100.00 (D-173).
            taxed: Pricing::tax(10000, $rate) > 0,
            ratingCount: $this->ratings[$p->id][0] ?? 0,
            ratingTenths: $this->ratings[$p->id][1] ?? 0,
            fromGulf: (bool) $p->from_gulf,
            shipGrams: ShippingRates::grams($p),
            brand: $p->brand,
            // The buyer finds "air fryer" on the Arabic pages too, and "خلاط" on the English ones.
            otherName: (string) (Language::english() ? $p->name : $p->name_en),
            // The store's own products only (docs/15-pre-launch.md, part 58.7, D-551).
            requestDays: $p->on_request && $p->merchant->is_owner ? Language::days($p->on_request_days ?: $this->requestDays) : null,
            otherText: Language::english() ? $p->description : implode(' ', [(string) $p->description_en, ...array_values($p->options_en ?? [])]),
        );

        return $product->withVariant($default->sku);
    }
}
