<?php

namespace Tests\Feature;

use App\Cart\Cart;
use Tests\TestCase;

/** An address with no route keeps the session on its 404 page (docs/17-redesign.md, part 13, F13, D-307). */
class NotFoundSessionTest extends TestCase
{
    public function test_the_404_of_an_unknown_address_shows_the_cart_count(): void
    {
        app(Cart::class)->set('TF-001', 2);

        $this->get('/nothing-here')->assertNotFound()
            ->assertSee(__('store.header.cart_count', ['count' => 2]));
    }

    /** The fallback route is GET only, so another method on an unknown address is refused with 405. */
    public function test_a_post_to_an_unknown_address_is_refused(): void
    {
        $this->post('/nothing-here')->assertStatus(405);
    }
}
