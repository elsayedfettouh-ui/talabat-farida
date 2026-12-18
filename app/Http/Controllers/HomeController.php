<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use App\Catalog\Filters;
use App\Support\HomePicks;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(Catalog $catalog): View
    {
        $home = require resource_path('mock/home.php');
        $products = $catalog->products();

        // Picked in /admin/content/home, else the number in the file (part 40, D-494).
        $newest = array_slice($products, 0, HomePicks::newCount());
        $shown = array_map(fn ($p) => $p->sku, $newest);

        // Picked in /admin/content/home, else the slug in the file; null when the picked category was deleted (part 39).
        $essentials = HomePicks::essentialsSlug();

        return view('pages.home', [
            'home' => $home,
            'categories' => $catalog->categories(),
            'newest' => $newest,
            // Picked in /admin/content/home, else the SKU in the file; hidden when the store no longer shows it (part 38, D-492).
            'featured' => HomePicks::products('featured', $catalog, $home['featured']['sku'])[0] ?? null,
            // The category section skips what "new" already shows, and hides when nothing is left (D-304).
            'essentials' => $essentials === null ? [] : array_values(array_filter(
                $catalog->products(new Filters(categories: [$essentials])),
                fn ($p) => ! in_array($p->sku, $shown, true),
            )),
            'essentialsCategory' => $essentials === null ? null : $catalog->category($essentials),
        ]);
    }
}
