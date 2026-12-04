<?php

namespace App\Catalog;

/**
 * Read-only product source for the storefront.
 * Pages depend on this interface only. The mock implementation is swapped
 * for the synced store tables in section 04 (docs/05-storefront.md, part 1).
 */
interface Catalog
{
    /** @return list<Category> */
    public function categories(): array;

    public function category(string $slug): ?Category;

    /** @return list<Product> */
    public function products(?Filters $filters = null): array;

    public function find(string $sku): ?Product;

    /** @return list<Product> */
    public function search(string $query, ?Filters $filters = null): array;
}
