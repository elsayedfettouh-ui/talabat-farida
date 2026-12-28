<?php

namespace App\Catalog;

/**
 * Shared catalog behaviour over in-memory lists: lookup, search, filters and sort.
 * Subclasses only say where the lists come from.
 */
abstract class ListCatalog implements Catalog
{
    /** @var array<string, array{categories: list<Category>, products: list<Product>}> By language: the names differ (docs/15-pre-launch.md, part 54). */
    private array $data = [];

    /** @var array<string, list<array{string, string}>> By language too. */
    private array $searchTexts = [];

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

    /**
     * Every word the buyer typed must be in the product's name, a variant SKU, the category,
     * the description or an option value, in either language and any order (D-342, D-344, D-540). The merchant is never
     * searched. Under "best" (the search default, D-345) products with every word in the name
     * or a SKU come first, newest first within each group.
     */
    public function search(string $query, ?Filters $filters = null): array
    {
        $words = SearchText::words($query);
        if ($words === []) {
            return [];
        }

        $matches = [];
        $first = [];
        $rest = [];
        foreach ($this->data()['products'] as $i => $product) {
            [$title, $all] = $this->searchTexts()[$i];
            if (! self::hasAll($all, $words)) {
                continue;
            }
            $matches[] = $product;
            if (self::hasAll($title, $words)) {
                $first[] = $product;
            } else {
                $rest[] = $product;
            }
        }

        // "new" keeps the load order, and the price sorts reorder the list in apply().
        if (($filters?->sort ?? 'best') === 'best') {
            $matches = [...$first, ...$rest];
        }

        return $this->apply($matches, $filters);
    }

    /** @return array{categories: list<Category>, products: list<Product>} */
    private function data(): array
    {
        return $this->data[app()->getLocale()] ??= $this->load();
    }

    /**
     * Each product's prepared text, made once per request: name and SKUs, then every searched field.
     *
     * @return list<array{string, string}>
     */
    private function searchTexts(): array
    {
        return $this->searchTexts[app()->getLocale()] ??= array_map(function (Product $p) {
            $skus = $p->variants === [] ? [$p->sku] : array_map(fn (Variant $v) => $v->sku, $p->variants);
            $values = [];
            foreach ($p->options as $option) {
                foreach ($option['values'] as $value) {
                    $values[] = $value['value'];
                }
            }
            $title = SearchText::prepare(implode(' ', [$p->name, $p->otherName, ...$skus]));

            return [$title, $title.' '.SearchText::prepare(implode(' ', [
                $this->category($p->category)?->name ?? '',
                $this->category($p->category)?->otherName ?? '',
                $p->description,
                $p->otherText,
                ...$values,
            ]))];
        }, $this->data()['products']);
    }

    /** @param  list<string>  $words */
    private static function hasAll(string $text, array $words): bool
    {
        foreach ($words as $word) {
            if (! str_contains($text, $word)) {
                return false;
            }
        }

        return true;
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
