<?php

namespace App\Catalog;

/**
 * Shared catalog behaviour over in-memory lists: lookup, search, filters and sort.
 * Subclasses only say where the lists come from.
 */
abstract class ListCatalog implements Catalog
{
    /** @var array{categories: list<Category>, products: list<Product>}|null */
    private ?array $data = null;

    /**
     * Products are listed newest first.
     *
     * @return array{categories: list<Category>, products: list<Product>}
     */
    abstract protected function load(): array;

    public function categories(): array
    {
        return $this->data()['categories'];
    }

    public function category(string $slug): ?Category
    {
        foreach ($this->categories() as $category) {
            if ($category->slug === $slug) {
                return $category;
            }
        }

        return null;
    }

    public function products(?Filters $filters = null): array
    {
        return $this->apply($this->data()['products'], $filters);
    }

    /** The product set on the variant with this SKU (D-132). */
    public function find(string $sku): ?Product
    {
        foreach ($this->data()['products'] as $product) {
            if ($found = $product->withVariant($sku)) {
                return $found;
            }
        }

        return null;
    }

    public function findById(int $id): ?Product
    {
        foreach ($this->data()['products'] as $product) {
            if ($id > 0 && $product->id === $id) {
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

        $matches = array_values(array_filter($this->data()['products'], function (Product $p) use ($query) {
            $haystack = $p->name.' '.$p->sku.' '.($this->category($p->category)?->name ?? '');

            return str_contains(mb_strtolower($haystack), $query);
        }));

        return $this->apply($matches, $filters);
    }

    /** @return array{categories: list<Category>, products: list<Product>} */
    private function data(): array
    {
        return $this->data ??= $this->load();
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
