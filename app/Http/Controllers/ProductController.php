<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use App\Catalog\Product;
use App\Models\ProductRating;
use App\Support\Tracking;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The product page at /products/{id}, with the variant picked by ?sku= (D-132).
 * An old SKU link moves to the new address for good (301).
 */
class ProductController extends Controller
{
    public function __invoke(Request $request, Catalog $catalog, string $key): View|RedirectResponse
    {
        $product = ctype_digit($key) ? $catalog->findById((int) $key) : null;
        if (! $product) {
            $bySku = $catalog->find($key) ?? abort(404);
            if ($bySku->id) {
                return redirect()->to($bySku->url().'?sku='.urlencode($bySku->sku), 301);
            }
            $product = $bySku;
        }

        $chosen = $request->query('sku');
        if (is_string($chosen) && $chosen !== '' && ($picked = $product->withVariant($chosen))) {
            $product = $picked;
        }

        // Four other products: same category first, then the rest.
        $others = array_filter($catalog->products(), fn (Product $p) => $p->id ? $p->id !== $product->id : $p->sku !== $product->sku);
        usort($others, fn (Product $a, Product $b) => ($b->category === $product->category) <=> ($a->category === $product->category));

        // "Viewed a product" for the measurement tools, if the buyer agreed (docs/15-pre-launch.md, part 22.4).
        Tracking::viewItem($product);

        return view('pages.product', [
            'product' => $product,
            'category' => $catalog->category($product->category),
            'related' => array_slice($others, 0, 4),
            // The newest approved buyer ratings (docs/15-pre-launch.md, part 30).
            'ratings' => $product->ratingCount ? ProductRating::query()->where('product_id', $product->id)
                ->where('status', ProductRating::APPROVED)->latest('decided_at')->latest('id')->limit(20)->get() : collect(),
        ]);
    }
}
