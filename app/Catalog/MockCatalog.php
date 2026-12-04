<?php

namespace App\Catalog;

/**
 * Catalog read from a PHP data file. Used by tests with fixture files.
 * The store itself reads the database (DbCatalog, D-079).
 */
final class MockCatalog extends ListCatalog
{
    public function __construct(private readonly ?string $path = null) {}

    protected function load(): array
    {
        $data = require $this->path ?? resource_path('mock/catalog.php');

        return [
            'categories' => array_map(
                fn (array $c) => new Category($c['slug'], $c['name'], $c['art'] ?? null),
                $data['categories'],
            ),
            'products' => array_map(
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
            ),
        ];
    }
}
