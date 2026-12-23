<?php

namespace Tests\Feature;

use App\Content\Content;
use App\Models\Admin;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The merchant terms of sale page and the time a store accepted them (docs/15-pre-launch.md, part 10.3). */
class MerchantTermsTest extends TestCase
{
    use MakesOrders;

    public function test_anyone_can_read_the_terms_before_signing_up(): void
    {
        $this->get('/merchant/terms')->assertOk()
            ->assertSee('<title>'.Content::field('merchant_terms', 'title'), false)
            ->assertSee('1. التسجيل والموافقة')->assertSee('9. القانون')
            ->assertSee('تخضع هذه الشروط لقوانين جمهورية مصر العربية.')
            ->assertDontSee('class="pside"', false);
    }

    public function test_an_approved_store_finds_the_terms_in_its_sidebar(): void
    {
        $merchant = $this->taxedMerchant();
        $this->actingAs($merchant->users()->where('is_primary', true)->firstOrFail(), 'merchant');

        $this->get('/merchant')->assertSee('href="'.route('merchant.terms').'"', false)->assertSee(__('merchant.nav.terms'));
        $this->get('/merchant/terms')->assertOk()
            ->assertSee('class="pside"', false)
            ->assertSee('merchant/terms"  aria-current="page" >', false)->assertSee('<span>'.__('merchant.nav.terms').'</span>', false); // the menu icon sits before the name (docs/19-panels-redesign-2.md, D-372)
    }

    public function test_the_admin_sees_when_a_store_accepted_the_terms(): void
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
        $old = $this->taxedMerchant();
        $new = $old->replicate();
        $new->forceFill(['phone' => '01044444444', 'email' => 'new@example.test', 'terms_accepted_at' => '2026-12-11 14:05:00'])->save();

        $this->get('/admin/merchants/'.$old->id)->assertOk()->assertSee(__('terms.accepted_at'))->assertSee(__('terms.not_accepted'));
        $this->get('/admin/merchants/'.$new->id)->assertOk()->assertSee($new->terms_accepted_at->display()->format('Y-m-d H:i'));
    }
}
