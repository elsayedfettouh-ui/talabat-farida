<?php

namespace App\Catalog;

/**
 * Listing filters from docs/05-storefront.md (part 4): category, highest price,
 * in stock only, and sort order.
 */
final class Filters
{
    /** "best" is the search default and shows on search only (D-345). */
    public const SORTS = ['best', 'new', 'low', 'high'];

    /**
     * @param  list<string>  $categories  Category slugs. Empty means all.
     * @param  int|null  $maxPriceMinor  Highest price in halalas. Null means no limit.
     */
    public function __construct(
        public readonly array $categories = [],
        public readonly ?int $maxPriceMinor = null,
        public readonly bool $inStockOnly = false,
        public readonly string $sort = 'new',
    ) {}
}
