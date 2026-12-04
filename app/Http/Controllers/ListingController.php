<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use Illuminate\Contracts\View\View;

class ListingController extends Controller
{
    public function all(): View
    {
        return view('pages.listing', [
            'title' => __('store.listing.all'),
            'description' => __('store.listing.all_description'),
            'category' => null,
        ]);
    }

    public function category(Catalog $catalog, string $slug): View
    {
        $category = $catalog->category($slug) ?? abort(404);

        return view('pages.listing', [
            'title' => $category->name,
            'description' => __('store.listing.category_description', ['name' => $category->name]),
            'category' => $category->slug,
        ]);
    }
}
