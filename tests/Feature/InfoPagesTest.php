<?php

namespace Tests\Feature;

use App\Models\Governorate;
use App\Models\Setting;
use Tests\TestCase;

/** The five static pages (D-015, D-025), filled for Egypt (docs/14-egypt.md, part 8). */
class InfoPagesTest extends TestCase
{
    public function test_each_page_opens_with_nav_and_none_is_a_draft(): void
    {
        $pages = [
            'about' => 'من نحن',
            'contact' => 'تواصل معنا',
            'returns' => 'سياسة الاسترجاع',
            'shipping' => 'الشحن والتوصيل',
            'privacy' => 'سياسة الخصوصية',
        ];

        foreach ($pages as $slug => $title) {
            $response = $this->get('/'.$slug)
                ->assertOk()
                ->assertSee('<title>'.$title.' | طلبات فريدة</title>', false)
                ->assertSee('<link rel="canonical" href="'.url('/'.$slug).'">', false)
                ->assertSee('aria-current="page">'.$title.'</a>', false)
                ->assertSee('<meta name="description"', false);
            // About has its text now (docs/15-pre-launch.md, part 10.1), so no page has a blank left.
            $response->assertDontSee('class="tbd"', false);
        }
    }

    public function test_about_sends_delivery_areas_to_the_shipping_page(): void
    {
        $this->get('/about')->assertOk()
            ->assertSee('ما يحتاجه البيت المصري من أدوات')
            ->assertSee('href="'.route('info.shipping').'"', false)
            ->assertSee('href="'.route('info.returns').'"', false);
    }

    public function test_contact_shows_the_phone_whatsapp_and_the_email_once_set(): void
    {
        $this->get('/contact')->assertSee('tel:01011895398', false)->assertSee('https://wa.me/201011895398', false)
            ->assertSee('24 ساعة، طوال أيام الأسبوع')->assertDontSee('mailto:', false);

        Setting::write('contact_email', 'help@example.test');
        $this->get('/contact')->assertSee('mailto:help@example.test', false);
    }

    public function test_shipping_lists_open_governorates_and_the_carrier(): void
    {
        $this->get('/shipping')->assertSee('القاهرة')->assertSee('50.00')->assertSee('2 لـ 4 أيام')->assertDontSee('الأقصر')
            ->assertDontSee('شركة الشحن');

        Governorate::query()->where('name', 'الأقصر')->update(['is_active' => true, 'shipping_fee' => '95']);
        Setting::write('shipping_carrier', 'بوسطة');
        $this->get('/shipping')->assertSee('الأقصر')->assertSee('95.00')->assertSee('شركة الشحن')->assertSee('بوسطة');
    }

    public function test_shipping_says_the_tax_is_added_for_sellers_who_charge_it(): void
    {
        // docs/15-pre-launch.md, part 18 (D-392): the table keeps the base fee, and a line names the rate.
        Setting::write('tax_rate', '14.00');
        $this->get('/shipping')->assertSee('50.00')->assertDontSee('57.00')
            ->assertSee('تُضاف ضريبة 14% على سعر الشحن إذا كان البائع مسجلاً في الضريبة.');

        Setting::write('tax_rate', '12.50');
        $this->get('/shipping')->assertSee('تُضاف ضريبة 12.5% على سعر الشحن');

        Setting::write('tax_rate', '0.00');
        $this->get('/shipping')->assertDontSee('تُضاف ضريبة');
    }

    public function test_returns_and_privacy_say_the_agreed_terms(): void
    {
        $this->get('/returns')->assertSee('خلال 14 يوماً من استلام الطلب')->assertSee('بتحويل إلى المحفظة أو تحويل بنكي');
        $this->get('/privacy')->assertSee('رقم 151 لسنة 2020');
    }

    public function test_footer_links_to_all_five(): void
    {
        $response = $this->get('/');
        foreach (['about', 'contact', 'returns', 'shipping', 'privacy'] as $slug) {
            $response->assertSee('href="'.url('/'.$slug).'"', false);
        }
    }
}
