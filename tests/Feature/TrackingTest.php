<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Livewire\AddToCart;
use App\Livewire\Admin\Settings;
use App\Models\Admin;
use App\Models\Setting;
use App\Support\Tracking;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Meta Pixel and Google Analytics 4 behind the consent bar (docs/15-pre-launch.md, part 22; D-401 to D-404).
 * The tools themselves load from resources/js/tracking.js after a "yes"; the page carries only the ids,
 * the buyer's choice and its events, never a Meta or Google address.
 */
class TrackingTest extends TestCase
{
    use MakesOrders;

    private const META = '123456789012345';

    private const GA = 'G-AB12CD34EF';

    /** The page's tracking settings as tracking.js reads them, or null when there are none. */
    private function config(string $html): ?array
    {
        return preg_match('~<script type="application/json" id="tf-tracking">(.*?)</script>~s', $html, $m) ? json_decode($m[1], true) : null;
    }

    private function noVendorCode(string $html): void
    {
        foreach (['connect.facebook.net', 'fbevents.js', 'googletagmanager.com', 'google-analytics.com', 'fbq(', 'gtag('] as $code) {
            $this->assertStringNotContainsString($code, $html);
        }
    }

    public function test_without_ids_there_is_no_bar_and_no_code(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertNull($this->config($html));
        $this->assertStringNotContainsString('id="consent"', $html);
        $this->assertStringNotContainsString('إعدادات ملفات تعريف الارتباط', $html);
        $this->noVendorCode($html);
    }

    public function test_the_bar_asks_first_and_remembers_the_choice(): void
    {
        Setting::write('meta_pixel_id', self::META);
        $html = $this->get('/')->assertOk()
            ->assertSee('نستخدم ملفات تعريف الارتباط لقياس الزيارات وتحسين الإعلانات. توافق على ذلك؟')
            ->assertSee('data-consent="yes"', false)->assertSee('data-consent="no"', false)
            ->assertSee('إعدادات ملفات تعريف الارتباط')->getContent();
        $this->assertSame(['meta' => self::META, 'ga' => null, 'currency' => 'EGP', 'choice' => null, 'events' => []], $this->config($html));
        $this->assertDoesNotMatchRegularExpression('~<section class="consent"[^>]*hidden~', $html);
        $this->noVendorCode($html);

        // The choice is read as JavaScript wrote it, without encryption; the bar stays closed after it.
        foreach (['yes', 'no'] as $choice) {
            $html = $this->withUnencryptedCookie(Tracking::COOKIE, $choice)->get('/')->assertOk()->getContent();
            $this->assertSame($choice, $this->config($html)['choice']);
            $this->assertMatchesRegularExpression('~<section class="consent"[^>]*hidden~', $html);
            $this->noVendorCode($html);
        }

        Setting::write('meta_pixel_id', null);
        Setting::write('ga4_id', self::GA);
        $this->assertSame(['meta' => null, 'ga' => self::GA], array_intersect_key($this->config($this->get('/')->getContent()), ['meta' => 1, 'ga' => 1]));
    }

    /** BUG-014: after a "no", Google's script wrote its cookie again on leaving the page. Its own switch stops it. */
    public function test_a_no_turns_google_off_at_once(): void
    {
        $this->assertStringNotContainsString('ga-disable', $this->get('/')->getContent());

        Setting::write('meta_pixel_id', self::META);
        $this->assertStringNotContainsString('ga-disable', $this->get('/')->getContent());

        Setting::write('ga4_id', self::GA);
        $this->assertStringContainsString("window['ga-disable-".self::GA."'] = choice.dataset.consent !== 'yes';", $this->get('/')->getContent());
    }

    public function test_the_events_carry_products_and_the_order_without_personal_data_or_merchant_names(): void
    {
        $this->fakeMail();
        Setting::write('ga4_id', self::GA);
        $this->taxedMerchant();

        $view = $this->config($this->followingRedirects()->get('/products/TF-POT')->assertOk()->getContent());
        $this->assertSame([['name' => 'view_item', 'value' => '169.86', 'items' => [['id' => 'TF-POT', 'name' => 'قدر كبير', 'price' => '169.86', 'qty' => 1]]]], $view['events']);

        Livewire::test(AddToCart::class, ['sku' => 'TF-POT'])->call('add', qty: 2)
            ->assertDispatched('track', name: 'add_to_cart', value: '339.72', items: [['id' => 'TF-POT', 'name' => 'قدر كبير', 'price' => '169.86', 'qty' => 2]]);

        app(Cart::class)->set('TF-001', 1);
        $checkout = $this->config($this->get('/checkout')->assertOk()->getContent());
        $this->assertSame('begin_checkout', $checkout['events'][0]['name']);
        $this->assertSame('488.72', $checkout['events'][0]['value']);
        $this->assertSame([2, 1], array_column($checkout['events'][0]['items'], 'qty'));

        app(Cart::class)->clear();
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1]);
        $html = $this->get('/checkout/done')->assertOk()->getContent();
        $purchase = $this->config($html)['events'][0];
        $this->assertSame(['purchase', (string) $order->number, '425.86', '107.00'], [$purchase['name'], $purchase['id'], $purchase['value'], $purchase['shipping']]);
        $this->assertSame(['TF-001', 'TF-POT'], array_column($purchase['items'], 'id'));
        $json = json_encode($this->config($html), JSON_UNESCAPED_UNICODE);
        foreach (['سارة', '01051234567', 'sara@example.test', 'الروضة', 'بيت القدور'] as $private) {
            $this->assertStringNotContainsString($private, $json);
        }

        // A reload does not send the purchase again.
        $this->assertSame([], $this->config($this->get('/checkout/done')->getContent())['events']);
    }

    public function test_the_settings_take_only_well_formed_ids(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        Livewire::test(Settings::class)->set('meta_pixel_id', '12345abc')->set('ga4_id', 'UA-1234')->call('save')
            ->assertHasErrors(['meta_pixel_id', 'ga4_id']);
        Livewire::test(Settings::class)->set('meta_pixel_id', '١٢٣٤٥٦٧٨٩٠١٢٣٤٥')->set('ga4_id', ' g-ab12cd34ef ')->call('save')->assertHasNoErrors();
        $this->assertSame([self::META, self::GA], [Setting::read('meta_pixel_id'), Setting::read('ga4_id')]);
        $this->get('/admin/logs')->assertSee('Meta Pixel ID');

        // The panels never show the bar nor load the tools.
        $html = $this->get('/admin')->assertOk()->getContent();
        $this->assertNull($this->config($html));
        $this->assertStringNotContainsString('id="consent"', $html);
    }

    public function test_the_privacy_page_names_the_tools(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('Meta Pixel و Google Analytics')->assertSee('دون اسمك أو هاتفك أو بريدك الإلكتروني');
    }
}
