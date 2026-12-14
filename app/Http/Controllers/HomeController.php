<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use App\Catalog\Filters;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(Catalog $catalog): View
    {
        $home = require resource_path('mock/home.php');
        $products = $catalog->products();

        $newest = array_slice($products, 0, $home['new_count']);
        $shown = array_map(fn ($p) => $p->sku, $newest);

        return view('pages.home', [
            'home' => $home,
            'categories' => $catalog->categories(),
            'newest' => $newest,
            'featured' => $catalog->find($home['featured']['sku']),
            // The category section skips what "new" already shows, and hides when nothing is left (D-304).
            'essentials' => array_values(array_filter(
                $catalog->products(new Filters(categories: [$home['essentials']])),
                fn ($p) => ! in_array($p->sku, $shown, true),
            )),
            'essentialsCategory' => $catalog->category($home['essentials']),
        ]);
    }
}
