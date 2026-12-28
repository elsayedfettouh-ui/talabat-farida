<?php

namespace App\Catalog;

final class Category
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly ?string $art = null,
        // Its name in the other language, for search only (docs/15-pre-launch.md, part 54).
        public readonly string $otherName = '',
    ) {}
}
