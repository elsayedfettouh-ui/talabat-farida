<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use App\Catalog\Product;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function __invoke(Catalog $catalog, string $sku): View
    {
        $product = $catalog->find($sku) ?? abort(404);

        // Four other products: same category first, then the rest.
        $others = array_filter($catalog->products(), fn (Product $p) => $p->sku !== $product->sku);
        usort($others, fn (Product $a, Product $b) => ($b->category === $product->category) <=> ($a->category === $product->category));

        return view('pages.product', [
            'product' => $product,
            'category' => $catalog->category($product->category),
            'related' => array_slice($others, 0, 4),
        ]);
    }
}
