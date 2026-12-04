<?php

namespace App\Catalog;

/**
 * Mock catalog read from resources/mock/catalog.php.
 * Replaced in section 04 by an implementation over the synced store tables.
 */
final class MockCatalog implements Catalog
{
    /** @var list<Category> */
    private array $categories;

    /** @var list<Product> */
    private array $products;

    public function __construct(?string $path = null)
    {
        $data = require $path ?? resource_path('mock/catalog.php');

        $this->categories = array_map(
            fn (array $c) => new Category($c['slug'], $c['name'], $c['art'] ?? null),
            $data['categories'],
        );

        $this->products = array_map(
            fn (array $p) => new Product(
                sku: $p['sku'],
                name: $p['name'],
                description: $p['description'],
                price: $p['price'],
                qty: $p['qty'],
                category: $p['category'],
                images: $p['images'] ?? [],
                art: $p['art'] ?? null,
            ),
            $data['products'],
        );
    }

    public function categories(): array
    {
        return $this->categories;
    }

    public function category(string $slug): ?Category
    {
        foreach ($this->categories as $category) {
            if ($category->slug === $slug) {
                return $category;
            }
        }

        return null;
    }

    public function products(?Filters $filters = null): array
    {
        return $this->apply($this->products, $filters);
    }

    public function find(string $sku): ?Product
    {
        foreach ($this->products as $product) {
            if ($product->sku === $sku) {
                return $product;
            }
        }

        return null;
    }

    public function search(string $query, ?Filters $filters = null): array
    {
        $query = mb_strtolower(trim($query));
        if ($query === '') {
            return [];
        }

        $matches = array_values(array_filter($this->products, function (Product $p) use ($query) {
            $haystack = $p->name.' '.$p->sku.' '.($this->category($p->category)?->name ?? '');

            return str_contains(mb_strtolower($haystack), $query);
        }));

        return $this->apply($matches, $filters);
    }

    /**
     * @param  list<Product>  $products
     * @return list<Product>
     */
    private function apply(array $products, ?Filters $filters): array
    {
        if (! $filters) {
            return $products;
        }

        $list = array_values(array_filter($products, fn (Product $p) => (! $filters->categories || in_array($p->category, $filters->categories, true))
            && (! $filters->inStockOnly || $p->inStock())
            && ($filters->maxPriceMinor === null || $p->priceMinor() <= $filters->maxPriceMinor)));

        if ($filters->sort === 'low') {
            usort($list, fn (Product $a, Product $b) => $a->priceMinor() <=> $b->priceMinor());
        } elseif ($filters->sort === 'high') {
            usort($list, fn (Product $a, Product $b) => $b->priceMinor() <=> $a->priceMinor());
        }

        return $list;
    }
}
