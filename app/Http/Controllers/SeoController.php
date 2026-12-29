<?php

namespace App\Http\Controllers;

use App\Catalog\Catalog;
use App\Support\Language;
use Illuminate\Http\Response;

/** sitemap.xml and robots.txt (docs/05-storefront.md, part 8). */
class SeoController extends Controller
{
    /** Pages kept out of search results; same list as the "noindex" pages. */
    public const PRIVATE = ['/cart', '/checkout', '/account', '/login', '/track', '/search', '/admin', '/merchant'];

    public function sitemap(Catalog $catalog): Response
    {
        $urls = function () use ($catalog) {
            $urls = [route('home'), route('products'), route('request')];
            foreach ($catalog->categories() as $category) {
                $urls[] = route('category', $category->slug);
            }
            foreach ($catalog->products() as $product) {
                $urls[] = $product->url();
            }
            foreach (InfoController::PAGES as $page) {
                $urls[] = route('info.'.$page);
            }

            return $urls;
        };
        // Every page in both languages, each naming the other (docs/15-pre-launch.md, part 54).
        $pages = array_map(null, $urls(), Language::in(Language::ENGLISH, $urls));

        return response()
            ->view('seo.sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (self::PRIVATE as $path) {
            $lines[] = 'Disallow: '.$path;
            // The same page in English; the panels have none (docs/15-pre-launch.md, part 54).
            if (! in_array($path, ['/admin', '/merchant'], true)) {
                $lines[] = 'Disallow: /'.Language::ENGLISH.$path;
            }
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
