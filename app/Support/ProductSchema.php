<?php

namespace App\Support;

use App\Catalog\Product;
use App\Catalog\Variant;
use App\Models\Product as ProductModel;
use App\Models\Setting;
use App\Orders\FreeShipping;
use App\Orders\Pricing;
use App\Orders\Ratings;
use App\Orders\ShippingRate;
use App\Orders\ShippingRates;
use App\Orders\Transitions;
use Illuminate\Support\Str;

/**
 * Product data for search engines on the product page (docs/15-pre-launch.md, part 27; D-441 to D-443):
 * schema.org Product with an Offer, or a ProductGroup with an Offer for each choice (part 57, D-544). Never the
 * merchant's name (D-036), no reviews. The brand is the one typed on the product (part 45, D-525). Every Offer
 * also has the returns and the shipping (part 49, D-534, D-537).
 */
final class ProductSchema
{
    /** The one country the store delivers in (ISO 3166-1). */
    private const COUNTRY = 'EG';

    /** The most days an order takes to be packed and handed to the courier; the least is the same day (D-537). */
    private const HANDLING_DAYS = 1;

    /** @return array<string, mixed> */
    public static function for(Product $product): array
    {
        $url = url('/products/'.$product->id);
        $description = Str::squish($product->description) ?: null;
        $image = ShareImage::product($product->sharePath)['url'];
        $brand = $product->brand ? ['@type' => 'Brand', 'name' => $product->brand] : null;
        $shipping = self::shipping($product);
        // Approved buyer ratings, when there are any (docs/15-pre-launch.md, part 30, D-464).
        $rating = $product->ratingCount > 0 ? [
            '@type' => 'AggregateRating',
            'ratingValue' => Ratings::format($product->ratingTenths),
            'reviewCount' => $product->ratingCount,
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null;

        if ($product->hasChoices()) {
            return array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'ProductGroup',
                'productGroupID' => (string) $product->id,
                'name' => $product->name,
                'description' => $description,
                'brand' => $brand,
                'image' => $image,
                'url' => $url,
                'aggregateRating' => $rating,
                // Each at the address that opens the page on it, the one the page itself writes (D-132).
                'hasVariant' => array_map(fn (Variant $v) => array_filter([
                    '@type' => 'Product',
                    'name' => $product->name.($v->label ? ' - '.$v->label : ''),
                    'description' => $description,
                    'sku' => $v->sku,
                    'image' => $image,
                    'offers' => self::offer($v->price, $v->qty > 0, $url.'?sku='.urlencode($v->sku), $shipping, $product->requestDays !== null),
                ], fn ($value) => $value !== null), array_values($product->variants)),
            ], fn ($value) => $value !== null);
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $description,
            'sku' => $product->sku,
            'brand' => $brand,
            'image' => $image,
            'url' => $url,
            'offers' => self::offer($product->price, $product->inStock(), $url, $shipping, $product->requestDays !== null),
            'aggregateRating' => $rating,
        ], fn ($value) => $value !== null);
    }

    /**
     * One price a buyer can pay. The shipping is free when this price alone reaches the free shipping amount.
     *
     * @param  ?array<string, mixed>  $shipping
     * @param  bool  $byRequest  Sold on request when it runs out: the returns window is not for it then (part 58.9, D-556).
     * @return array<string, mixed>
     */
    private static function offer(string $price, bool $inStock, string $url, ?array $shipping, bool $byRequest): array
    {
        if ($shipping && FreeShipping::applies(Money::toMinor($price))) {
            $shipping['shippingRate'] = ['@type' => 'MonetaryAmount', 'value' => '0', 'currency' => Currency::code()];
        }

        return [
            '@type' => 'Offer',
            'price' => $price,
            'priceCurrency' => Currency::code(),
            'availability' => 'https://schema.org/'.($inStock ? 'InStock' : 'OutOfStock'),
            'url' => $url,
        ] + array_filter(['hasMerchantReturnPolicy' => $inStock || ! $byRequest ? self::returns() : null, 'shippingDetails' => $shipping]);
    }

    /** @return array<string, mixed> The store's returns page as Google reads it: the buyer pays to send it back. */
    private static function returns(): array
    {
        return [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => self::COUNTRY,
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => Transitions::RETURN_DAYS,
            'returnMethod' => 'https://schema.org/ReturnByMail',
            'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility',
        ];
    }

    /**
     * Shipping of one piece, paid; offer() makes it free. Google takes no governorates for Egypt, only the whole country, so it gets the
     * highest price a buyer can meet, by the product's weight, and the shortest to the longest delivery time.
     * The store's times count from the order, and Google adds the packing days to the days on the road, so the
     * packing days come off the longest one (D-537): the two together are the time the buyer reads in the store.
     *
     * @return ?array<string, mixed> Null when nothing delivers, or no delivery time is written: Google needs one.
     */
    private static function shipping(Product $product): ?array
    {
        if ($product->id === null || $product->merchantId === null) {
            return null;
        }
        $rates = ShippingRates::everywhere($product->merchantId);
        $days = array_merge(...array_map(fn (ShippingRate $rate) => self::days($rate->days), $rates));
        if (! $rates || ! $days) {
            return null;
        }

        $grams = ShippingRates::grams(ProductModel::query()->findOrFail($product->id, ['id', 'weight', 'length', 'width', 'height']));
        $minor = max(array_map(fn (ShippingRate $rate) => $rate->forGrams($grams), $rates));
        $minor += $product->taxed ? Pricing::tax($minor, (string) Setting::read('tax_rate', '0.00')) : 0;
        $road = max(0, max($days) - self::HANDLING_DAYS);

        return [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => ['@type' => 'MonetaryAmount', 'maxValue' => Money::format($minor), 'currency' => Currency::code()],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => self::COUNTRY],
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => self::HANDLING_DAYS, 'unitCode' => 'DAY'],
                'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => min($road, ...$days), 'maxValue' => $road, 'unitCode' => 'DAY'],
            ],
        ];
    }

    /** @return list<int> The days in "2 إلى 4 أيام"; none for a text that is not in days. */
    private static function days(?string $text): array
    {
        $text = Digits::western((string) $text);
        if (! preg_match('/يوم|[أا]يام/u', $text) || preg_match('/ساع|[أا]سبوع|[أا]سابيع|شهر/u', $text)) {
            return [];
        }
        preg_match_all('/\d+/', $text, $found);

        return array_map(intval(...), $found[0]);
    }

    /** The JSON for a script tag: "</script>" in a name or description cannot close it. */
    public static function json(Product $product): string
    {
        return json_encode(self::for($product), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }
}
