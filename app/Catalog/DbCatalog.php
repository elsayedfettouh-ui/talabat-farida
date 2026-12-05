<?php

namespace App\Catalog;

use App\Models\Category as CategoryModel;
use App\Models\Product as ProductModel;
use App\Support\Money;
use App\Support\ProductPicture;

/**
 * Catalog read from the store tables (docs/03-database.md, D-079).
 * Until section 06 adds variant choice, each product shows its first variant.
 * Real uploads become image URLs; demo paths stay line drawings (docs/08-admin.md, part 7).
 */
final class DbCatalog extends ListCatalog
{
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
                $paths = $p->images->pluck('path');

                return new Product(
                    sku: $variant->sku,
                    name: $p->name,
                    description: $p->description,
                    price: Money::fromStored($variant->price),
                    qty: $variant->qty,
                    category: $p->category->slug,
                    images: $paths->map(fn ($path) => ProductPicture::url($path))->filter()->values()->all(),
                    art: ProductPicture::art($paths->first()) ?? $p->category->art ?? 'basket',
                );
            });

        return [
            'categories' => $categories->map(fn (CategoryModel $c) => new Category($c->slug, $c->name, $c->art))->all(),
            'products' => $products->values()->all(),
        ];
    }
}
