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

    /** The product set on the variant with this SKU. */
    public function find(string $sku): ?Product;

    /** The product by its id, set on its cheapest variant in stock. */
    public function findById(int $id): ?Product;

    /** @return list<Product> */
    public function search(string $query, ?Filters $filters = null): array;
}
