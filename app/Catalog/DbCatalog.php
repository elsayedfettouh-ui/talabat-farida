<?php

namespace App\Catalog;

use App\Models\Category as CategoryModel;
use App\Models\Product as ProductModel;
use App\Support\Money;

/**
 * Catalog read from the store tables (docs/03-database.md, D-079).
 * Until section 06 adds variant choice, each product shows its first variant.
 */
final class DbCatalog extends ListCatalog
{
    /** Demo images point at the line drawings instead of real files, e.g. "demo/art/pan.svg". */
    public const DEMO_ART = '#^demo/art/([a-z]+)\.svg$#';

    protected function load(): array
    {
        $categories = CategoryModel::query()->orderBy('sort_order')->orderBy('id')->get();

        $products = ProductModel::query()
            ->visible()
            ->with(['category', 'variants', 'images'])
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->filter(fn (ProductModel $p) => $p->variants->isNotEmpty())
            ->map(function (ProductModel $p) {
                $variant = $p->variants->first();
                $image = $p->images->first()?->path;

                return new Product(
                    sku: $variant->sku,
                    name: $p->name,
                    description: $p->description,
                    price: Money::fromStored($variant->price),
                    qty: $variant->qty,
                    category: $p->category->slug,
                    art: $image && preg_match(self::DEMO_ART, $image, $m) ? $m[1] : ($p->category->art ?? 'basket'),
                );
            });

        return [
            'categories' => $categories->map(fn (CategoryModel $c) => new Category($c->slug, $c->name, $c->art))->all(),
            'products' => $products->values()->all(),
        ];
    }
}
