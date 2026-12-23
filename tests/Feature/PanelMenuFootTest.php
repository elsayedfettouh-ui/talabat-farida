<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** On phones the panel header is one row, so the name and sign-out also sit at the foot of the menu (docs/18-panels-redesign.md, D-318). */
class PanelMenuFootTest extends TestCase
{
    use MakesOrders, RefreshDatabase;

    public function test_the_merchant_menu_ends_with_the_name_and_sign_out(): void
    {
        $merchant = $this->taxedMerchant();
        $user = $merchant->users()->where('is_primary', true)->first();
        $html = $this->actingAs($user, 'merchant')->get('/merchant')->assertOk()->getContent();

        $foot = $this->foot($html);
        $this->assertStringContainsString($merchant->trade_name.' — '.$user->name, $foot);
        $this->assertStringContainsString('action="'.route('merchant.logout').'"', $foot);
        $this->assertSame(2, substr_count($html, 'action="'.route('merchant.logout').'"'));
    }

    public function test_the_admin_menu_ends_with_sign_out_only(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $html = $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()])->get('/admin')->assertOk()->getContent();

        $foot = $this->foot($html);
        $this->assertStringContainsString('action="'.route('admin.logout').'"', $foot);
        $this->assertStringNotContainsString(' — ', $foot);
    }

    public function test_pages_without_a_menu_have_no_foot(): void
    {
        $this->get('/merchant/register')->assertOk()->assertDontSee('pside-foot', false);
    }

    private function foot(string $html): string
    {
        $this->assertSame(1, preg_match('~<div class="pside-foot">(.*?)</div>~s', $html, $m));

        return $m[1];
    }

    /** Deleting is red, as in the table rows (docs/18-panels-redesign.md, part 11, D-322). */
    public function test_the_merchant_product_page_shows_delete_in_red(): void
    {
        $merchant = $this->taxedMerchant();
        $user = $merchant->users()->where('is_primary', true)->first();
        $product = $merchant->products()->first();

        $this->actingAs($user, 'merchant')->get(route('merchant.products.show', $product))
            ->assertOk()->assertSee('class="btn line danger" type="button" wire:click="delete"', false);
    }

    /** Keyboard users can skip the header and the menu (docs/18-panels-redesign.md, part 14, D-326). */
    public function test_panels_start_with_a_skip_link_to_the_main_content(): void
    {
        $merchant = $this->taxedMerchant();
        $user = $merchant->users()->where('is_primary', true)->first();
        $html = $this->actingAs($user, 'merchant')->get('/merchant')->assertOk()->getContent();

        $skip = '<a class="skip" href="#main">'.e(__('store.skip')).'</a>';
        $this->assertStringContainsString($skip, $html);
        $this->assertLessThan(strpos($html, '<header class="ptop">'), strpos($html, $skip), 'The skip link comes before the header.');
        $this->assertStringContainsString('<main class="pbody" id="main" tabindex="-1">', $html);
        auth('merchant')->logout();
        $this->get('/merchant/register')->assertOk()->assertSee('<main class="wrap pmain" id="main" tabindex="-1">', false);
    }
}
