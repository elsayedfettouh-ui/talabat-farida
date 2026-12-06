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

        return view('pages.home', [
            'home' => $home,
            'categories' => $catalog->categories(),
            'newest' => array_slice($products, 0, $home['new_count']),
            'featured' => $catalog->find($home['featured']['sku']),
            'essentials' => $catalog->products(new Filters(categories: [$home['essentials']])),
            'essentialsCategory' => $catalog->category($home['essentials']),
        ]);
    }
}
