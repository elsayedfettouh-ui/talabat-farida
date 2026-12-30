<?php

namespace Tests\Feature;

use App\Admin\ProductData;
use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Content\Content;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\ContentEdit;
use App\Livewire\Admin\ProductForm;
use App\Livewire\CancelOrder;
use App\Livewire\Checkout;
use App\Mail\StoreMessage;
use App\Models\Admin;
use App\Models\Category;
use App\Models\ContentVersion;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Orders\OrderAlerts;
use App\Support\Language;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The store in English at /en (docs/15-pre-launch.md, part 54; D-539 to D-541). */
class EnglishStoreTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        // The migration ran before the demo catalog was there.
        $english = require database_path('content/english.php');
        foreach (Category::query()->get() as $c) {
            $c->update(['name_en' => $english['categories'][$c->name]]);
        }
        foreach (Product::query()->get() as $p) {
            $p->forceFill(['name_en' => $english['products'][$p->name]['name'], 'description_en' => $english['products'][$p->name]['description']])->save();
        }
        app()->forgetScopedInstances();
    }

    protected function tearDown(): void
    {
        app()->setLocale(Language::ARABIC);
        parent::tearDown();
    }

    private function admin(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function buyer(): Customer
    {
        return Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'Sara']);
    }

    /** What a person reads on the page, without scripts, styles and the language switch. */
    private function readable(string $html): string
    {
        $html = preg_replace(['~<(script|style)\b.*?</\1>~s', '~<a class="(?:act act-lang|cats-lang)".*?</a>~s', '~<link[^>]*>~'], ' ', $html);

        return html_entity_decode(preg_replace('~\s+(?:wire:[\w.:-]+|x-[\w.:-]+|value|href|action)="[^"]*"~', ' ', $html));
    }

    private function assertNoArabic(string $html, string $page): void
    {
        preg_match_all('~[^<>\n]{0,40}\p{Arabic}[^<>\n]{0,40}~u', $this->readable($html), $found);
        $this->assertSame([], $found[0], $page);
    }

    public function test_every_store_page_has_an_english_copy_with_no_arabic_left(): void
    {
        $product = Product::query()->where('name', 'قدر طبخ بغطاء')->firstOrFail();
        foreach (['/en', '/en/products', '/en/c/cook', '/en/products/'.$product->id, '/en/search?q=pot', '/en/search?q=zzzz', '/en/cart', '/en/login', '/en/track',
            '/en/request', '/en/about', '/en/contact', '/en/returns', '/en/shipping', '/en/privacy', '/en/terms'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringContainsString('<html lang="en" dir="ltr">', $html, $page);
            $this->assertNoArabic($html, $page);
        }
    }

    public function test_the_arabic_pages_did_not_move_or_change_language(): void
    {
        $this->get('/en/products')->assertOk()->assertSee('All products');
        $this->get('/products')->assertOk()->assertSee('<html lang="ar" dir="rtl">', false)->assertSee('كل المنتجات')
            ->assertSee('href="'.url('/c/cook').'"', false)->assertDontSee('href="'.url('/en/c/cook').'"', false);
    }

    public function test_links_and_forms_of_an_english_page_stay_in_english(): void
    {
        $html = $this->get('/en/products')->getContent();
        foreach (['href="'.url('/en').'"', 'action="'.url('/en/search').'"', 'href="'.url('/en/cart').'"', 'href="'.url('/en/account').'"', 'href="'.url('/en/c/cook').'"', 'href="'.url('/en/terms').'"'] as $link) {
            $this->assertStringContainsString($link, $html);
        }
        // The one way back to Arabic is the switch, in the bar and in the phone menu.
        preg_match_all('~<a[^>]+href="'.preg_quote(url('/'), '~').'(?!/en["/?#])[^"]*"[^>]*>~', $html, $arabic);
        $this->assertCount(2, $arabic[0]);
        foreach ($arabic[0] as $link) {
            $this->assertStringContainsString('hreflang="ar"', $link);
        }
    }

    public function test_the_switch_goes_to_the_same_page_and_keeps_the_search(): void
    {
        $this->get('/search?q=pot')->assertOk()->assertSee('href="'.url('/en/search').'?q=pot" lang="en" hreflang="en" aria-label="English"', false);
        $this->get('/en/search?q=pot')->assertOk()->assertSee('href="'.url('/search').'?q=pot" lang="ar" hreflang="ar" aria-label="العربية"', false);
        $this->get('/')->assertSee('class="act act-lang" href="'.url('/en').'"', false);
        $this->get('/en')->assertSee('class="act act-lang" href="'.url('/').'"', false);
    }

    public function test_search_engines_see_both_pages_as_one_in_two_languages(): void
    {
        foreach (['/about' => '/about', '/en/about' => '/en/about'] as $page => $self) {
            $this->get($page)->assertSee('<link rel="canonical" href="'.url($self).'">', false)
                ->assertSee('<link rel="alternate" hreflang="ar" href="'.url('/about').'">', false)
                ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/en/about').'">', false)
                ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/about').'">', false);
        }
        $this->get('/en/cart')->assertDontSee('rel="alternate"', false);
        $this->get('/en/about')->assertSee('content="en_US"', false);
    }

    public function test_what_has_no_english_copy_stays_at_one_address(): void
    {
        foreach (['/en/admin', '/en/merchant', '/en/sitemap.xml', '/en/robots.txt', '/en/en/products', '/en/up'] as $page) {
            $this->get($page)->assertNotFound();
        }
        $this->get('/english')->assertNotFound()->assertSee('لم نجد الصفحة');
        $this->get('/en/no-such-page')->assertNotFound()->assertSee('Page not found')->assertSee('href="'.url('/en').'"', false);
    }

    public function test_a_product_without_english_text_shows_its_arabic_one(): void
    {
        $product = Product::query()->where('name', 'قدر طبخ بغطاء')->firstOrFail();
        $product->forceFill(['name_en' => null, 'description_en' => null])->save();
        app()->forgetScopedInstances();

        $this->get('/en/products/'.$product->id)->assertOk()->assertSee('<h1>قدر طبخ بغطاء</h1>', false)->assertSee('Add to cart')->assertSee('class="desc pre" dir="auto"', false);
    }

    public function test_options_are_shown_in_english_and_picked_by_the_same_variant(): void
    {
        $product = Product::query()->where('name', 'خلاط كهربائي')->firstOrFail();
        $data = ProductData::from($product);
        $data['has_variants'] = true;
        $data['options'] = [['name' => 'اللون', 'values' => ['أحمر', 'أسود']]];
        $data['variants'] = [
            ['values' => ['أحمر']] + $data['variants'][0],
            ['id' => null, 'sku' => 'TF-900', 'values' => ['أسود'], 'price' => '200.000', 'compare_at_price' => null, 'qty' => 4],
        ];
        ProductData::apply($product, $data);
        $product->forceFill(['options_en' => ['اللون' => 'Color', 'أحمر' => 'Red', 'أسود' => 'Black']])->save();
        app()->forgetScopedInstances();

        $this->get('/en/products/'.$product->id.'?sku=TF-900')->assertOk()->assertSee('<legend>Color</legend>', false)->assertSee('>Black</button>', false)->assertDontSee('أسود');

        app()->setLocale('en');
        $this->assertSame('Black', app(Catalog::class)->find('TF-900')->variantLabel);
        app()->setLocale('ar');
        $this->assertSame('أسود', app(Catalog::class)->find('TF-900')->variantLabel);
    }

    public function test_an_english_checkout_saves_the_order_and_its_messages_in_arabic(): void
    {
        Mail::fake();
        Setting::query()->updateOrCreate(['key' => OrderAlerts::KEY], ['value' => 'store@example.test']);
        $this->actingAs($this->buyer(), 'customer');
        app(Cart::class)->set('TF-001', 1);

        app()->setLocale('en');
        $test = Livewire::test(Checkout::class)->assertSee('Choose a governorate')->assertSeeHtml('<option value="الجيزة">Giza</option>')
            ->call('next')->assertSee('Enter your full name.')->assertSee('Enter a valid Egyptian phone number')
            ->set('name', 'Sara Ahmed')->set('phone', '01051234567')->set('city', 'الجيزة')->set('area', 'Dokki')->set('address', 'Street 12, building 4')
            ->call('next')->assertSee('Cash on delivery')->call('next')->assertSee('Giza, Dokki, Street 12, building 4')
            ->call('confirm')->assertSee('You must agree to the terms')
            ->set('terms', true)->call('confirm')->assertRedirect(url('/checkout/done'));
        $this->assertStringEndsWith('/en/checkout/done', $test->effects['redirect']);
        $this->assertSame('en', app()->getLocale());
        app()->setLocale('ar');
        $this->assertSame('قدر طبخ بغطاء', Order::query()->latest('id')->firstOrFail()->merchantOrders[0]->items[0]->shownName());
        app()->setLocale('en');

        $order = Order::query()->with('merchantOrders.items')->latest('id')->firstOrFail();
        $item = $order->merchantOrders[0]->items[0];
        $this->assertSame('الجيزة', $order->city);
        $this->assertSame('قدر طبخ بغطاء', $item->product_name);
        $this->assertSame('Cooking Pot with Lid', $item->shownName());

        $mails = Mail::queued(StoreMessage::class);
        $this->assertCount(2, $mails);
        foreach ($mails as $mail) {
            $this->assertMatchesRegularExpression('~^\P{Latin}+$~u', $mail->title);
            $this->assertStringContainsString('ج.م', $mail->lines[0]);
            $this->assertStringNotContainsString('/en/', $mail->url);
        }

        app()->setLocale('ar');
        $this->get('/en/checkout/done')->assertOk()->assertSee('We received your order')->assertSee('Cooking Pot with Lid')->assertSee('Giza, Dokki')->assertDontSee('قدر');
        $this->get('/checkout/done')->assertOk()->assertSee('استلمنا طلبك')->assertSee('قدر طبخ بغطاء')->assertSee('الجيزة، Dokki');
    }

    public function test_the_buyers_order_pages_are_in_english(): void
    {
        $buyer = $this->buyer();
        $order = $this->placeOrder(['TF-001' => 2], customerId: $buyer->id, email: '');
        $order->forceFill(['name' => 'Sara Ahmed', 'area' => 'Dokki', 'address' => 'Street 12'])->save();
        $this->actingAs($buyer, 'customer');

        foreach (['/en/account', '/en/account/orders/'.$order->number, '/en/account/wishlist', '/en/account/notifications', '/en/track/'.$order->number, '/en/orders/'.$order->number.'/print'] as $page) {
            $this->assertNoArabic($this->get($page)->assertOk()->getContent(), $page);
        }
    }

    public function test_cancelling_from_an_english_page_tells_the_buyer_in_english_and_writes_arabic_messages(): void
    {
        Mail::fake();
        $buyer = $this->buyer();
        $order = $this->placeOrder(['TF-001' => 1], customerId: $buyer->id);
        $this->actingAs($buyer, 'customer');

        app()->setLocale('en');
        Livewire::test(CancelOrder::class, ['number' => $order->number])->assertSee('Cancel order')->call('cancel')->assertHasNoErrors();
        $this->assertSame('Your order was cancelled', session('toast'));
        app()->setLocale('ar');

        $row = DatabaseNotification::query()->where('notifiable_id', $buyer->id)->where('data', 'like', '%cancelled_all%')->firstOrFail();
        $this->assertSame('/account/orders/'.$order->number, $row->data['url']);
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => str_starts_with($m->title, 'أُلغي طلبك'));

        // The bell keeps the key, so each page reads it in its own language, and its link follows.
        $this->get('/en/account/notifications')->assertSee('Your order '.$order->number.' was cancelled');
        $this->get('/account/notifications')->assertSee('أُلغي طلبك رقم '.$order->number);
        $this->get('/en/account/notifications/'.$row->id)->assertRedirect(url('/en/account/orders/'.$order->number));
    }

    public function test_google_brings_the_buyer_back_to_the_english_page(): void
    {
        config(['services.google.client_id' => 'x', 'services.google.client_secret' => 'y', 'services.google.redirect' => 'http://localhost/auth/google/callback']);
        $this->get('/en/account')->assertRedirect(url('/en/login'));
        $this->get('/en/auth/google')->assertRedirect();

        $user = (new GoogleUser)->setRaw(['email_verified' => true])->map(['id' => 'g-9', 'email' => 'new@example.test', 'name' => 'New Buyer']);
        Socialite::shouldReceive('driver->user')->andReturn($user);
        $this->get('/auth/google/callback')->assertRedirect(url('/en/account'))->assertSessionHas('toast', 'You are signed in');
    }

    public function test_the_menu_signs_out_to_the_english_home_page(): void
    {
        $this->actingAs($this->buyer(), 'customer');
        $this->get('/en/products')->assertSee('action="'.url('/en/logout').'"', false)->assertSee('data-confirm="Sign out?"', false);
        $this->post('/en/logout')->assertRedirect(url('/en'))->assertSessionHas('toast', 'You are signed out');
        $this->assertGuest('customer');
    }

    public function test_search_finds_either_language_from_both_pages(): void
    {
        foreach (['/search?q=blenders' => 'خلاط كهربائي', '/search?q=خلاط' => 'خلاط كهربائي', '/en/search?q=Blender' => 'Electric Blender', '/en/search?q=خلاط' => 'Electric Blender', '/search?q=cookware' => 'قدر طبخ بغطاء'] as $page => $name) {
            $this->get($page)->assertOk()->assertSee($name);
        }
    }

    public function test_delivery_times_read_in_english_and_odd_ones_stay(): void
    {
        app()->setLocale('en');
        foreach (['2 إلى 4 أيام' => '2 to 4 days', '٣ إلى ٥ أيام' => '3 to 5 days', '2 لـ 4 أيام' => '2 to 4 days', '1 يوم' => '1 day', 'خلال 24 ساعة' => '24 hours', 'يومين' => '2 days', 'حسب شركة الشحن' => 'حسب شركة الشحن'] as $typed => $shown) {
            $this->assertSame($shown, Language::days($typed), $typed);
        }
        $this->assertNull(Language::days(null));
        app()->setLocale('ar');
        $this->assertSame('2 إلى 4 أيام', Language::days('2 إلى 4 أيام'));
    }

    public function test_the_english_words_have_the_same_keys_and_blanks_as_the_arabic_ones(): void
    {
        $flat = fn (string $file) => Arr::dot(require lang_path($file));
        $blanks = function (string $text): array {
            preg_match_all('/:[a-z]+/', $text, $m);
            sort($m[0]);

            return array_values(array_unique($m[0]));
        };
        $this->assertSame([], array_diff(array_keys($flat('ar/store.php')), array_keys($flat('en/store.php'))), 'store words with no English');

        foreach (['store', 'orders', 'returns', 'ratings', 'alerts', 'special', 'errors', 'confirm', 'notifications', 'admin', 'panel', 'payments'] as $file) {
            $arabic = $flat("ar/$file.php");
            foreach ($flat("en/$file.php") as $key => $text) {
                $this->assertArrayHasKey($key, $arabic, "$file.$key");
                $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $text, "$file.$key");
                $this->assertSame([], array_diff($blanks($text), $blanks($arabic[$key]), [':count']), "$file.$key");
            }
        }
        $names = Governorate::query()->pluck('name')->all();
        $this->assertSame([], array_diff($names, array_keys(require lang_path('en/places.php'))));
    }

    public function test_the_english_texts_are_edited_from_the_texts_screen(): void
    {
        $this->admin();
        $this->get('/admin/content')->assertOk()->assertSee('النصوص بالإنجليزية')->assertSee('/admin/content/terms_en', false);
        $this->get('/admin/content/terms_en')->assertOk()->assertSee('الشروط والأحكام للمشتري (بالإنجليزية)');
        $before = Content::version('about');

        Livewire::test(ContentEdit::class, ['key' => 'about_en'])->set('intro.0', 'A new first line.')->call('save')->assertHasNoErrors();
        // The moving bar may be left empty in English too.
        Livewire::test(ContentEdit::class, ['key' => 'ticker_en'])->set('fields.line_1', '')->set('fields.line_2', '')->call('save')->assertHasNoErrors();

        $this->assertSame(2, Content::version('about_en'));
        $this->assertSame($before, Content::version('about'));
        $this->get('/en/about')->assertSee('A new first line.');
        $this->get('/about')->assertDontSee('A new first line.');
        $this->get('/en')->assertDontSee('class="ticker"', false);

        $url = Livewire::test(ContentEdit::class, ['key' => 'about_en'])->set('intro.0', 'Only a draft.')->call('preview');
        $this->get(route('admin.content.preview', 'about_en'))->assertOk()->assertSee('Only a draft.')->assertSee('dir="ltr"', false);
        $this->get('/en/about')->assertDontSee('Only a draft.');
    }

    public function test_every_page_for_the_buyer_has_a_first_english_text(): void
    {
        // The store's WhatsApp messages to the buyer are always in Arabic (docs/15-pre-launch.md, part 58.12).
        $arabic = array_diff(array_keys(Content::PAGES), array_filter(array_keys(Content::PAGES), Content::isEnglish(...)), ['merchant_terms', 'special_quote']);
        foreach ($arabic as $key) {
            $this->assertArrayHasKey($key.'_en', Content::PAGES);
            $this->assertTrue(ContentVersion::query()->where('key', $key.'_en')->where('version', 1)->exists(), $key);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', json_encode(Content::defaults()[$key.'_en'], JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_the_admin_writes_the_english_name_description_and_options(): void
    {
        $this->admin();
        $product = Product::query()->where('name', 'خلاط كهربائي')->firstOrFail();
        ProductImage::query()->where('product_id', $product->id)->exists() || $product->images()->create(['path' => 'art:pot', 'position' => 0]);

        $form = Livewire::test(ProductForm::class, ['product' => $product])
            ->assertSet('name_en', 'Electric Blender')
            ->set('name_en', ' Kitchen Blender ')->set('description_en', 'A big one.')
            ->set('weight', '2')
            ->set('has_variants', true)
            ->set('options.0.name', 'اللون')->set('options.0.values', 'أحمر، أسود')
            ->set('options.0.name_en', 'Color')->set('options.0.values_en', 'Red')
            ->set('variants.0.price', '100')->set('variants.1.price', '110')
            ->call('save')->assertHasErrors('options.0.values_en');
        $form->set('options.0.values_en', 'Red, Black')->call('save')->assertHasNoErrors();

        $product->refresh();
        $this->assertSame('Kitchen Blender', $product->name_en);
        $this->assertSame('A big one.', $product->description_en);
        $this->assertEquals(['اللون' => 'Color', 'أحمر' => 'Red', 'أسود' => 'Black'], $product->options_en);
        Livewire::test(ProductForm::class, ['product' => $product])->assertSet('options.0.name_en', 'Color')->assertSet('options.0.values_en', 'Red, Black');
    }

    public function test_the_admin_writes_the_english_category_name(): void
    {
        $this->admin();
        $id = Category::query()->where('slug', 'cook')->value('id');
        Livewire::test(Categories::class)->call('edit', $id)->assertSet('name_en', 'Cookware')->set('name_en', 'Pots & Pans')->call('save')->assertHasNoErrors();
        app()->forgetScopedInstances();
        $this->get('/en/c/cook')->assertSee('Pots &amp; Pans', false);
        $this->get('/c/cook')->assertSee('أدوات الطبخ')->assertDontSee('Pots &amp; Pans', false);
    }

    public function test_the_migration_fills_known_products_and_leaves_written_ones(): void
    {
        $english = require database_path('content/english.php');
        foreach ($english['products'] as $name => $text) {
            $this->assertLessThanOrEqual(200, mb_strlen($text['name']), $name);
            $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $text['name'].$text['description'], $name);
        }
        $this->assertCount(23, array_filter(array_keys($english['products']), fn (string $n) => (bool) preg_match('/نيوتريكوك|فيليبس|براون|كينوود|راسل|نوتري/u', $n)));
        $this->assertSame(0, ProductVariant::query()->whereNull('sku')->count());
    }
}
