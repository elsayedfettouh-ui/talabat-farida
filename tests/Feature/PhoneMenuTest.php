<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The phone menu starts with home and ends with signing in or out (D-538). */
class PhoneMenuTest extends TestCase
{
    use RefreshDatabase;

    private function menu(string $page): string
    {
        $html = $this->get($page)->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<nav class="wrap cats".*?</nav>~s', $html, $found), $page);

        return $found[0];
    }

    public function test_a_guest_gets_home_first_and_sign_in_last(): void
    {
        foreach (['/', '/products', '/cart', '/track'] as $page) {
            $menu = $this->menu($page);

            $this->assertMatchesRegularExpression('~^<nav[^>]*>\s*<a class="cats-home" href="'.preg_quote(url('/'), '~').'"~u', $menu, $page);
            $this->assertMatchesRegularExpression('~<a class="cats-sign" href="'.preg_quote(route('login'), '~').'"[^>]*>.*تسجيل الدخول</a>\s*</nav>$~su', $menu, $page);
            $this->assertStringNotContainsString('تسجيل الخروج', $menu, $page);
        }
    }

    public function test_a_signed_in_buyer_gets_sign_out_with_a_confirm_question(): void
    {
        $this->actingAs(Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'سارة']), 'customer');
        $menu = $this->menu('/products');

        $this->assertStringContainsString('<form class="cats-sign" method="post" action="'.route('logout').'">', $menu);
        $this->assertStringContainsString('name="_token"', $menu);
        $this->assertStringContainsString('data-confirm="تسجّل الخروج؟"', $menu);
        $this->assertStringNotContainsString('تسجيل الدخول', $menu);
    }

    public function test_the_sign_out_in_the_menu_signs_the_buyer_out(): void
    {
        $this->actingAs(Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'سارة']), 'customer');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest('customer');
        $this->assertStringContainsString('تسجيل الدخول', $this->menu('/'));
    }
}
