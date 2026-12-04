<?php

namespace App\Catalog;

final class Category
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly ?string $art = null,
    ) {}
}
