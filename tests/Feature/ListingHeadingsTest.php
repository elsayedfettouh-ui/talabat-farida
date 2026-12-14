<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Listing pages keep the heading order h1, h2, h3 (docs/17-redesign.md, part 14, Z4, D-308). */
class ListingHeadingsTest extends TestCase
{
    public function test_the_products_page_has_an_h2_before_the_card_titles(): void
    {
        $html = $this->get('/products')->assertOk()->getContent();

        preg_match_all('~<h([1-6])\b~', $html, $levels);
        $levels = array_map('intval', $levels[1]);
        $first3 = array_search(3, $levels, true);

        $this->assertNotFalse($first3);
        $this->assertContains(2, array_slice($levels, 0, $first3));
        $this->assertStringContainsString('<h2 class="sr">'.__('store.orders.products').'</h2>', $html);
    }

    public function test_an_empty_search_has_no_products_heading(): void
    {
        $this->get('/search?q=zzzz')->assertOk()
            ->assertDontSee('<h2 class="sr">'.__('store.orders.products').'</h2>', false);
    }
}
