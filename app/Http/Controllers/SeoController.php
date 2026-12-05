<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use Illuminate\Http\Response;

/** sitemap.xml and robots.txt (docs/05-storefront.md, part 8). */
class SeoController extends Controller
{
    /** Pages kept out of search results; same list as the "noindex" pages. */
    public const PRIVATE = ['/cart', '/checkout', '/account', '/login', '/track', '/search', '/admin', '/merchant'];

    public function sitemap(Catalog $catalog): Response
    {
        $urls = [route('home'), route('products')];
        foreach ($catalog->categories() as $category) {
            $urls[] = route('category', $category->slug);
        }
        foreach ($catalog->products() as $product) {
            $urls[] = route('product', $product->sku);
        }
        foreach (InfoController::PAGES as $page) {
            $urls[] = route('info.'.$page);
        }

        return response()
            ->view('seo.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (self::PRIVATE as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
