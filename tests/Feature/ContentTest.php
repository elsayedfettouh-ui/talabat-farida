<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Content\Content;
use App\Livewire\Admin\ContentEdit;
use App\Livewire\Admin\Settings;
use App\Livewire\Checkout;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\ContentVersion;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The store texts edited from /admin/content, the buyer terms and the contact numbers (docs/15-pre-launch.md, part 13). */
class ContentTest extends TestCase
{
    use MakesOrders, RefreshDatabase;

    private function signIn(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    public function test_every_page_starts_on_version_one_with_todays_text(): void
    {
        $this->assertSame(count(Content::PAGES), ContentVersion::query()->where('version', 1)->count());

        $this->get('/about')->assertOk()->assertSee('بدأنا طلبات فريدة لنجمع في مكان واحد')->assertSee('<meta name="description" content="تعرّف على طلبات فريدة، متجر أدوات المنزل.">', false);
        // A section link is a line of its own at the end of the section (D-339).
        $this->get('/returns')->assertOk()->assertSee('تواصل معنا ومعك رقم الطلب.')
            ->assertSee('<p class="content-link"><a class="link" href="'.route('info.contact').'">تواصل معنا</a></p>', false);
        $this->get('/shipping')->assertOk()->assertSee('يُحسب الشحن مرة واحدة لكل شحنة في الطلب');
        $this->get('/contact')->assertOk()->assertSee('24 ساعة، طوال أيام الأسبوع')->assertSee('tel:01011895398', false)->assertSee('https://wa.me/201011895398', false);
        $this->get('/')->assertOk()->assertSee('كل أدوات بيتك في مكان واحد')->assertSee('نص تعريفي قصير عن المتجر');
        $this->get('/merchant/terms')->assertOk()->assertSee('<h1 tabindex="-1">شروط البيع في طلبات فريدة</h1>', false)->assertSee('9. القانون');
    }

    public function test_the_buyer_terms_page_is_in_the_footer_and_the_sitemap(): void
    {
        $this->get('/terms')->assertOk()->assertSee('<h1 tabindex="-1">الشروط والأحكام</h1>', false)
            ->assertSee('10. التواصل والقانون')->assertSee('تخضع هذه الشروط لقوانين جمهورية مصر العربية.');
        $this->get('/')->assertSee('<a href="'.url('/terms').'">الشروط والأحكام</a>', false);
        $this->get('/sitemap.xml')->assertSee(route('info.terms'), false);
    }

    public function test_saving_makes_a_new_version_the_store_shows_at_once(): void
    {
        $admin = $this->signIn();

        Livewire::test(ContentEdit::class, ['key' => 'about'])
            ->set('intro.0', 'نص جديد عن المتجر.')
            ->set('sections.0.title', 'حكايتنا')
            ->set('sections.0.text.0', '  سطر   فيه مسافات  ')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('loaded', 2)
            ->assertSet('sections.0.text.0', 'سطر فيه مسافات');

        $row = ContentVersion::query()->where('key', 'about')->where('version', 2)->sole();
        $this->assertSame($admin->id, $row->admin_id);
        $this->get('/about')->assertSee('نص جديد عن المتجر.')->assertSee('<h2>حكايتنا</h2>', false)->assertDontSee('<h2>قصتنا</h2>', false);

        $log = AdminLog::query()->where('action', 'content.updated')->sole();
        $this->assertSame('content', $log->subject_type);
        $this->assertSame(['من نحن' => [1, 2]], $log->changes);
    }

    public function test_restoring_copies_an_old_version_into_a_new_one(): void
    {
        $this->signIn();
        $edit = Livewire::test(ContentEdit::class, ['key' => 'returns'])->set('intro.0', 'مقدمة ثانية.')->call('save');
        $this->get('/returns')->assertSee('مقدمة ثانية.');

        $edit->call('restore', 1)->assertSet('loaded', 3)->assertSet('intro.0', 'توضح هذه الصفحة متى يمكنك إرجاع منتج، وكيف.');

        $this->assertSame(3, ContentVersion::query()->where('key', 'returns')->count());
        $this->assertSame(1, ContentVersion::query()->where('key', 'returns')->where('version', 3)->value('restored_from'));
        $this->get('/returns')->assertSee('توضح هذه الصفحة متى يمكنك إرجاع منتج، وكيف.')->assertDontSee('مقدمة ثانية.');
        $this->assertSame('من النسخة 1', AdminLog::query()->where('action', 'content.restored')->sole()->reason);
    }

    public function test_a_preview_shows_the_draft_without_saving_it(): void
    {
        $this->signIn();

        $url = Livewire::test(ContentEdit::class, ['key' => 'privacy'])->set('intro.0', 'مسودة لم تُحفظ.')->call('preview')->assertHasNoErrors()->effects['returns'][0];
        $this->assertSame(route('admin.content.preview', 'privacy'), $url);

        $this->get($url)->assertOk()->assertSee('مسودة لم تُحفظ.')->assertSee(__('store.content.preview'));
        $this->get('/privacy')->assertSee('توضح هذه الصفحة البيانات التي نجمعها منك')->assertDontSee('مسودة لم تُحفظ.')->assertDontSee(__('store.content.preview'));
        $this->assertSame(1, ContentVersion::query()->where('key', 'privacy')->count());

        // The home page and the merchant terms preview too; with no draft the address goes back to the form.
        Livewire::test(ContentEdit::class, ['key' => 'footer'])->set('fields.about', 'نحن متجر بيتك.')->call('preview');
        $this->get(route('admin.content.preview', 'footer'))->assertOk()->assertSee('نحن متجر بيتك.');
        $this->get(route('admin.content.preview', 'merchant_terms'))->assertRedirect(route('admin.content.edit', 'merchant_terms'));
    }

    public function test_only_the_super_admin_opens_the_texts(): void
    {
        $merchant = $this->taxedMerchant();
        $this->actingAs($merchant->users()->sole(), 'merchant')->get('/admin/content')->assertRedirect(route('login'));

        $this->signIn();
        $this->get('/admin/content')->assertOk()->assertSee('الشروط والأحكام للمشتري')->assertSee('النص الأول');
        $this->get('/admin/content/terms')->assertOk()->assertSee('النسخ السابقة');
        $this->get('/admin/content/nothing')->assertNotFound();
        $this->get('/admin/content/nothing/preview')->assertNotFound();
    }

    public function test_text_is_shown_as_text_never_as_html(): void
    {
        $this->signIn();
        Livewire::test(ContentEdit::class, ['key' => 'about'])->set('intro.0', '<b>عريض</b><script>alert(1)</script>')->call('save')->assertHasNoErrors();

        $this->get('/about')->assertSee('&lt;b&gt;عريض&lt;/b&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_the_form_checks_lengths_links_and_empty_parts(): void
    {
        $this->signIn();

        Livewire::test(ContentEdit::class, ['key' => 'about'])
            ->set('intro.0', str_repeat('ب', Content::TEXT_MAX + 1))
            ->set('sections.0.title', str_repeat('ع', Content::TITLE_MAX + 1))
            ->set('sections.0.link', 'https://evil.example')
            ->call('save')
            ->assertHasErrors(['intro.0' => 'max', 'sections.0.title' => 'max', 'sections.0.link' => 'in']);

        // A required field of the home page cannot be left empty.
        Livewire::test(ContentEdit::class, ['key' => 'home'])->set('fields.hero_title', '  ')->call('save')->assertHasErrors(['fields.hero_title' => 'required']);

        // Empty paragraphs, points and sections are dropped; a page with nothing at all is refused.
        Livewire::test(ContentEdit::class, ['key' => 'returns'])
            ->call('addSection')->call('addLine', 1, 'list')->set('sections.1.list.2', '')
            ->call('save')->assertHasNoErrors();
        $body = ContentVersion::query()->where('key', 'returns')->where('version', 2)->value('body');
        $this->assertCount(4, $body['sections']);
        $this->assertCount(2, $body['sections'][1]['list']);

        $empty = Livewire::test(ContentEdit::class, ['key' => 'privacy'])->set('fields.description', 'وصف.');
        $empty->set('intro', [])->set('sections', [])->set('fields.description', '')->call('save')->assertHasErrors('fields.description');
        $this->assertSame(1, ContentVersion::query()->where('key', 'privacy')->count());
    }

    public function test_a_save_on_top_of_a_newer_version_is_refused(): void
    {
        $this->signIn();
        $old = Livewire::test(ContentEdit::class, ['key' => 'about']);
        Livewire::test(ContentEdit::class, ['key' => 'about'])->set('intro.0', 'من تبويب آخر.')->call('save');

        $old->set('intro.0', 'من التبويب القديم.')->call('save')->assertHasErrors('stale');
        $this->get('/about')->assertSee('من تبويب آخر.')->assertDontSee('من التبويب القديم.');
    }

    public function test_sections_move_and_go(): void
    {
        $this->signIn();
        Livewire::test(ContentEdit::class, ['key' => 'returns'])
            ->call('moveSection', 0, 1)->assertSet('sections.0.title', 'الشروط')->assertSet('sections.1.title', 'المدة')
            ->call('removeSection', 3)->call('save')->assertHasNoErrors();

        $titles = array_column(Content::get('returns')['sections'], 'title');
        $this->assertSame(['الشروط', 'المدة', 'الخطوات'], $titles);
    }

    public function test_an_order_needs_the_terms_and_keeps_their_version(): void
    {
        $this->signIn();
        Livewire::test(ContentEdit::class, ['key' => 'terms'])->set('intro.0', 'شروط معدلة.')->call('save');
        auth('admin')->logout();

        app(Cart::class)->set('TF-001', 1);
        $test = Livewire::test(Checkout::class)
            ->set('name', 'سارة أحمد')->set('phone', '01051234567')->set('email', 'sara@example.test')->set('city', 'الجيزة')->set('area', 'الروضة')->set('address', 'شارع 12، مبنى 4')
            ->call('next')->call('next')
            ->assertSee('href="'.route('info.terms').'" target="_blank"', false)->assertSet('terms', false)
            ->call('confirm')
            ->assertHasErrors('terms')->assertSee(__('store.checkout.terms_required'))->assertNoRedirect();
        $this->assertSame(0, Order::query()->count());

        $test->set('terms', true)->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame(2, Order::query()->sole()->terms_version);
    }

    public function test_the_admin_sees_which_terms_version_an_order_and_a_store_took(): void
    {
        $merchant = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-001' => 1]);
        $merchant->forceFill(['terms_accepted_at' => now(), 'terms_version' => 1])->save();
        $old = $this->placeOrder(['TF-001' => 1]);
        $old->forceFill(['terms_version' => null])->save();

        $this->signIn();
        $this->get('/admin/orders/'.$order->number)->assertSee(__('admin.orders.terms'))->assertSee('النسخة 1');
        $this->get('/admin/orders/'.$old->number)->assertSee(__('admin.orders.terms_before'));
        $this->get('/admin/merchants/'.$merchant->id)->assertSee(__('terms.version'))->assertSee('النسخة 1');
    }

    public function test_phone_and_whatsapp_come_from_the_settings(): void
    {
        $this->signIn();

        Livewire::test(Settings::class)
            ->assertSet('contact_phone', '01011895398')
            ->set('contact_phone', '٠١٢٢ ٣٣٣ ٤٤٤٤')->set('contact_whatsapp', '12345')
            ->call('save')->assertHasErrors(['contact_whatsapp' => 'regex'])
            ->set('contact_whatsapp', '')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('01223334444', Setting::read('contact_phone'));
        $this->assertNull(Setting::read('contact_whatsapp'));
        $this->assertArrayHasKey(__('admin.settings.contact_phone'), AdminLog::query()->where('action', 'settings.update')->sole()->changes);

        $this->get('/contact')->assertSee('tel:01223334444', false)->assertDontSee('wa.me', false)->assertDontSee('<h2>واتساب</h2>', false);
    }
}
