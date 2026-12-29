<?php

namespace App\Catalog;

use App\Support\Money;

/**
 * A product as the storefront sees it, read-only. The SKU, price and stock are
 * those of one variant: the cheapest in stock in lists, or the one asked for
 * by find() (docs/06-orders.md, part 8). Prices include tax (D-130).
 */
final class Product
{
    /**
     * @param  string  $price  Shown price with tax, in the currency's decimals, e.g. "171.35". Never a float.
     * @param  list<string>  $images  Large copies (1200 px), for the product page and the home hero (part 15.4).
     * @param  list<Variant>  $variants  Every variant; empty for fixture products with one SKU.
     * @param  list<array{name: string, values: list<array{id: int, value: string}>}>  $options
     * @param  ?int  $merchantId  Groups cart lines into shipments; never shown to the buyer (D-036).
     * @param  int  $taxMinor  Tax included in one unit's price.
     * @param  bool  $taxed  The merchant charges tax, so the page says "tax included" (D-173).
     */
    public function __construct(
        public readonly string $sku,
        public readonly string $name,
        public readonly string $description,
        public readonly string $price,
        public readonly int $qty,
        public readonly string $category,
        public readonly array $images = [],
        public readonly ?string $art = null,
        public readonly int $id = 0,
        public readonly ?string $variantLabel = null,
        public readonly array $variants = [],
        public readonly array $options = [],
        public readonly ?int $merchantId = null,
        public readonly int $taxMinor = 0,
        public readonly bool $taxed = true,
        // The chosen variant's price before the discount, with tax, and the whole percent off (D-242 to D-244).
        public readonly ?string $comparePrice = null,
        public readonly ?int $discount = null,
        // $comparePrice is the market price, so nothing says "before the discount" (docs/15-pre-launch.md, part 56, D-543).
        public readonly bool $market = false,
        // Small copies (600 px) in the same order, for cards, the cart and thumbnails; empty means use $images.
        public readonly array $thumbs = [],
        // The first photo's path, for the link preview picture (docs/15-pre-launch.md, part 16.4).
        public readonly ?string $sharePath = null,
        // Approved buyer ratings: how many, and the average in tenths, 43 = 4.3 (docs/15-pre-launch.md, part 30).
        public readonly int $ratingCount = 0,
        public readonly int $ratingTenths = 0,
        // The super admin's "وارد الخليج" mark (docs/15-pre-launch.md, part 35).
        public readonly bool $fromGulf = false,
        // One piece in grams for shipping, by weight or size (docs/14-egypt.md, part 5.1, D-510).
        public readonly int $shipGrams = 0,
        // Above the name on the product page, and for search engines (docs/15-pre-launch.md, part 45, D-529).
        public readonly ?string $brand = null,
        // The name, then the rest of its text, in the other language: for search only (docs/15-pre-launch.md, part 54).
        public readonly string $otherName = '',
        public readonly string $otherText = '',
        // How long it takes to bring it when it runs out and is sold on request, "20 إلى 30 يوماً"; null when it is not (part 58.7, D-551).
        public readonly ?string $requestDays = null,
    ) {}

    /**
     * The small copies, or the large ones when there are none (fixtures, local design photos).
     *
     * @return list<string>
     */
    public function thumbs(): array
    {
        return $this->thumbs ?: $this->images;
    }

    public function inStock(): bool
    {
        return $this->qty > 0;
    }

    /** Ran out, and the store brings it on request: "order it for me" in the place of the cart (docs/15-pre-launch.md, part 58.7, D-551). */
    public function onRequest(): bool
    {
        return $this->requestDays !== null && ! $this->inStock();
    }

    /** Price in halalas, for exact arithmetic. */
    public function priceMinor(): int
    {
        return Money::toMinor($this->price);
    }

    /** The product page; fixture products without an id keep the SKU link. */
    public function url(): string
    {
        return url('/products/'.($this->id ?: $this->sku));
    }

    /** True when the buyer picks a variant on the product page. */
    public function hasChoices(): bool
    {
        return count($this->variants) > 1;
    }

    /** True when the variants have different prices, so the card says "from". */
    public function variesInPrice(): bool
    {
        return count(array_unique(array_map(fn (Variant $v) => $v->price, $this->variants))) > 1;
    }

    public function hasVariant(string $sku): bool
    {
        return $this->variants === [] ? $this->sku === $sku : $this->variant($sku) !== null;
    }

    /** The same product set on another of its variants. */
    public function withVariant(string $sku): ?self
    {
        if ($this->variants === []) {
            return $this->sku === $sku ? $this : null;
        }
        $v = $this->variant($sku);
        if (! $v) {
            return null;
        }

        return new self(
            sku: $v->sku, name: $this->name, description: $this->description, price: $v->price, qty: $v->qty,
            category: $this->category, images: $this->images, art: $this->art, id: $this->id, variantLabel: $v->label,
            variants: $this->variants, options: $this->options, merchantId: $this->merchantId,
            taxMinor: Money::toMinor($v->price) - Money::toMinor($v->basePrice),
            taxed: $this->taxed,
            comparePrice: $v->comparePrice,
            discount: $v->discount,
            market: $v->market,
            thumbs: $this->thumbs,
            sharePath: $this->sharePath,
            ratingCount: $this->ratingCount,
            ratingTenths: $this->ratingTenths,
            fromGulf: $this->fromGulf,
            shipGrams: $this->shipGrams,
            brand: $this->brand,
            otherName: $this->otherName,
            otherText: $this->otherText,
            requestDays: $this->requestDays,
        );
    }

    private function variant(string $sku): ?Variant
    {
        foreach ($this->variants as $v) {
            if ($v->sku === $sku) {
                return $v;
            }
        }

        return null;
    }
}
