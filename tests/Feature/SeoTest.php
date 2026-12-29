<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use Tests\TestCase;

/** sitemap.xml and robots.txt (docs/05-storefront.md, part 8). */
class SeoTest extends TestCase
{
    public function test_sitemap_lists_indexed_pages_only(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        // Home, all products, "order from the Gulf", 5 categories, 12 products, 6 static pages (the terms in docs/15-pre-launch.md, part 13.4), each in Arabic and English (part 54).
        $this->assertCount(52, $locs);
        $this->assertCount(26, array_filter($locs, fn (string $loc) => preg_match('~^'.preg_quote(url('/en'), '~').'(/|$)~', $loc)));
        // Product pages are listed by id (docs/06-orders.md, part 8).
        $id = fn (string $sku) => ProductVariant::query()->where('sku', $sku)->value('product_id');
        foreach (['/', '/en', '/en/products', '/en/c/cook', '/products', '/c/cook', '/products/'.$id('TF-001'), '/products/'.$id('TF-008'), '/about', '/privacy', '/request', '/en/request'] as $path) {
            $this->assertContains(url($path), $locs);
        }
        foreach (['/cart', '/checkout', '/account', '/login', '/track', '/search'] as $path) {
            $this->assertNotContains(url($path), $locs);
        }

        // Every listed page opens.
        foreach ($locs as $loc) {
            $this->get($loc)->assertOk();
        }
    }

    public function test_robots_blocks_private_pages_and_points_to_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("User-agent: *\nDisallow: /cart\nDisallow: /en/cart\nDisallow: /checkout\nDisallow: /en/checkout\nDisallow: /account\nDisallow: /en/account\nDisallow: /login\nDisallow: /en/login\nDisallow: /track\nDisallow: /en/track\nDisallow: /search\nDisallow: /en/search\nDisallow: /admin\nDisallow: /merchant\n", false)
            ->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }
}
