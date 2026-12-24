<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The header has a house icon that leads to the home page, on phones and on wide screens (D-523). */
class HomeLinkTest extends TestCase
{
    public function test_store_pages_have_the_house_link_for_phones_and_wide_screens(): void
    {
        foreach (['/products', '/cart', '/track', '/contact'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('~<a class="home-btn" href="'.preg_quote(url('/'), '~').'" aria-label="الرئيسية"\s*>~u', $html, $page);
            $this->assertMatchesRegularExpression('~<a class="cats-home" href="'.preg_quote(url('/'), '~').'"\s*>~u', $html, $page);
        }
    }

    public function test_the_home_page_marks_the_link_as_the_current_page(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<a class="home-btn"[^>]*aria-current="page"~u', $html);
        $this->assertMatchesRegularExpression('~<a class="cats-home"[^>]*aria-current="page"~u', $html);
    }

    public function test_the_search_still_works_from_the_header(): void
    {
        $this->get('/products')->assertSee('role="search" action="'.url('/search').'"', false);
    }
}
