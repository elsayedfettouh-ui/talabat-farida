<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The five static pages (D-015, D-025). */
class InfoPagesTest extends TestCase
{
    public function test_each_page_opens_with_nav_and_draft_note(): void
    {
        $pages = [
            'about' => 'من نحن',
            'contact' => 'تواصل معنا',
            'returns' => 'سياسة الاسترجاع',
            'shipping' => 'الشحن والتوصيل',
            'privacy' => 'سياسة الخصوصية',
        ];

        foreach ($pages as $slug => $title) {
            $this->get('/'.$slug)
                ->assertOk()
                ->assertSee('<title>'.$title.' | طلبات فريدة</title>', false)
                ->assertSee('<link rel="canonical" href="'.url('/'.$slug).'">', false)
                ->assertSee('aria-current="page">'.$title.'</a>', false)
                ->assertSee('class="tbd"', false)
                ->assertSee('نص مسودة. المظلل يتعبى من صاحب المتجر.')
                ->assertSee('<meta name="description"', false);
        }
    }

    public function test_footer_links_to_all_five(): void
    {
        $response = $this->get('/');
        foreach (['about', 'contact', 'returns', 'shipping', 'privacy'] as $slug) {
            $response->assertSee('href="'.url('/'.$slug).'"', false);
        }
    }
}
