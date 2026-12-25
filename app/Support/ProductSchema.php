<?php

namespace App\Support;

use App\Catalog\Product;
use App\Catalog\Variant;
use App\Orders\Ratings;
use Illuminate\Support\Str;

/**
 * Product data for search engines on the product page (docs/15-pre-launch.md, part 27; D-441 to D-443):
 * schema.org Product with an Offer, or an AggregateOffer for a product with choices. Never the merchant's
 * name (D-036), no reviews, no returns or shipping. The brand is the one typed on the product (part 45, D-525).
 */
final class ProductSchema
{
    /** @return array<string, mixed> */
    public static function for(Product $product): array
    {
        $url = url('/products/'.$product->id);
        $currency = Currency::code();
        $variants = $product->hasChoices() ? $product->variants : [];

        if ($variants) {
            $prices = array_map(fn (Variant $v) => Money::toMinor($v->price), $variants);
            $offers = [
                '@type' => 'AggregateOffer',
                'lowPrice' => Money::format(min($prices)),
                'highPrice' => Money::format(max($prices)),
                'offerCount' => count($variants),
                'priceCurrency' => $currency,
                'availability' => self::availability(collect($variants)->contains(fn (Variant $v) => $v->qty > 0)),
            ];
        } else {
            $offers = [
                '@type' => 'Offer',
                'price' => $product->price,
                'priceCurrency' => $currency,
                'availability' => self::availability($product->inStock()),
                'url' => $url,
            ];
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => Str::squish($product->description) ?: null,
            'sku' => $product->sku,
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand] : null,
            'image' => ShareImage::product($product->sharePath)['url'],
            'url' => $url,
            'offers' => $offers,
            // Approved buyer ratings, when there are any (docs/15-pre-launch.md, part 30, D-464).
            'aggregateRating' => $product->ratingCount > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => Ratings::format($product->ratingTenths),
                'reviewCount' => $product->ratingCount,
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
        ], fn ($value) => $value !== null);
    }

    /** The JSON for a script tag: "</script>" in a name or description cannot close it. */
    public static function json(Product $product): string
    {
        return json_encode(self::for($product), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }

    private static function availability(bool $inStock): string
    {
        return 'https://schema.org/'.($inStock ? 'InStock' : 'OutOfStock');
    }
}
