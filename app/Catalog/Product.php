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
     * @param  list<string>  $images
     * @param  list<Variant>  $variants  Every variant; empty for fixture products with one SKU.
     * @param  list<array{name: string, values: list<array{id: int, value: string}>}>  $options
     * @param  ?int  $merchantId  Groups cart lines into shipments; never shown to the buyer (D-036).
     * @param  int  $taxMinor  Tax included in one unit's price.
     * @param  int  $shippingMinor  The merchant's shipping per shipment, tax included (D-137).
     * @param  int  $shippingTaxMinor  Tax included in that shipping.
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
        public readonly int $shippingMinor = 0,
        public readonly int $shippingTaxMinor = 0,
        public readonly bool $taxed = true,
    ) {}

    public function inStock(): bool
    {
        return $this->qty > 0;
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
            shippingMinor: $this->shippingMinor, shippingTaxMinor: $this->shippingTaxMinor, taxed: $this->taxed,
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
