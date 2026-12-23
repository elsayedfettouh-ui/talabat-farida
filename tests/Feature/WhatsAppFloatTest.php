<?php

namespace Tests\Feature;

use App\Admin\OwnerStore;
use App\Cart\Cart;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\Setting;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** The floating WhatsApp button on store pages (docs/15-pre-launch.md, part 17; D-382 to D-389). */
class WhatsAppFloatTest extends TestCase
{
    private const GENERAL = 'مرحباً، لدي استفسار عن متجر طلبات فريدة.';

    public function test_the_link_takes_an_optional_message(): void
    {
        $this->assertSame('https://wa.me/201012345678', WhatsApp::link('01012345678'));
        $this->assertSame('https://wa.me/201012345678', WhatsApp::link('01012345678', ''));
        $this->assertSame('https://wa.me/966501234567?text=%D8%B3%D9%84%D8%A7%D9%85%0Aa%20b', WhatsApp::link('+966501234567', "سلام\na b"));
        $this->assertNull(WhatsApp::link(null, 'سلام'));
    }

    public function test_without_a_number_the_button_does_not_show(): void
    {
        Setting::write('contact_whatsapp', null);

        $this->page('/')->assertDontSee('wa-float', false);
    }

    public function test_store_pages_show_the_button_with_the_general_message(): void
    {
        Setting::write('contact_whatsapp', '01012345678');
        $href = 'https://wa.me/201012345678?text='.rawurlencode(self::GENERAL);

        foreach (['/', '/products', '/cart', '/search?q=قدر', '/contact', '/login', '/track'] as $url) {
            $this->page($url)->assertSee('<a class="wa-float" href="'.$href.'" target="_blank" rel="noopener" aria-label="تواصل معنا على واتساب" title="تواصل معنا على واتساب">', false);
        }
    }

    public function test_an_international_number_drops_the_plus(): void
    {
        Setting::write('contact_whatsapp', '+966501234567');

        $this->page('/')->assertSee('href="https://wa.me/966501234567?text='.rawurlencode(self::GENERAL).'"', false);
    }

    public function test_the_product_page_asks_about_the_product_with_its_link(): void
    {
        Setting::write('contact_whatsapp', '01012345678');
        $product = $this->ownerProduct();
        $text = "مرحباً، لدي استفسار عن هذا المنتج: إبريق شاي & فناجين\n".url('/products/'.$product->id);

        $this->page('/products/'.$product->id.'?sku=TF-0500')
            ->assertSee('<a class="wa-float" href="https://wa.me/201012345678?text='.rawurlencode($text).'"', false);
    }

    public function test_checkout_and_the_error_page_have_no_button(): void
    {
        Setting::write('contact_whatsapp', '01012345678');

        app(Cart::class)->set('TF-001', 1);
        $this->page('/checkout')->assertDontSee('wa-float', false);

        $this->app->forgetScopedInstances();
        $this->get('/products/999999')->assertNotFound()->assertDontSee('wa-float', false);
    }

    public function test_the_panels_never_show_the_button(): void
    {
        Setting::write('contact_whatsapp', '01012345678');

        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
        $this->get('/admin/settings')->assertOk()->assertDontSee('wa-float', false);

        $merchant = new Merchant([
            'trade_name' => 'متجر الأواني', 'contact_name' => 'سارة', 'phone' => '01051234567', 'email' => 'sara@example.test',
            'cr_number' => '1010123456', 'iban' => 'EG380019000500000000263180002', 'city' => 'القاهرة',
        ]);
        $merchant->forceFill(['status' => MerchantStatus::Approved])->save();
        $user = $merchant->users()->create(['name' => 'سارة', 'email' => 'sara@example.test', 'phone' => '01051234567', 'password' => 'secret123']);
        $user->forceFill(['is_primary' => true])->save();
        Auth::guard('merchant')->login($user);
        $this->get('/merchant')->assertOk()->assertDontSee('wa-float', false);
    }

    private function ownerProduct(): Product
    {
        $product = new Product(['category_id' => Category::first()->id, 'name' => 'إبريق شاي & فناجين', 'description' => 'إبريق للتجربة']);
        $product->merchant()->associate(OwnerStore::get());
        $product->forceFill(['status' => ProductStatus::Approved])->save();
        $product->variants()->create(['sku' => 'TF-0500', 'price' => '50.000', 'qty' => 5]);

        return $product;
    }

    /** A store page read fresh, as a new request would (the catalog is per request). */
    private function page(string $url)
    {
        $this->app->forgetScopedInstances();

        return $this->get($url)->assertOk();
    }
}
