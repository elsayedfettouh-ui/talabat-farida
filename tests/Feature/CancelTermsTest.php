<?php

namespace Tests\Feature;

use App\Content\Content;
use App\Content\Places;
use App\Livewire\Admin\ContentEdit;
use App\Models\Admin;
use App\Models\ContentVersion;
use App\Models\Setting;
use App\Orders\CancelTerms;
use App\Orders\QuoteMessage;
use App\Support\Language;
use Livewire\Livewire;
use Tests\TestCase;

/** The cancel terms of special requests, written in /admin/content/special_cancel (docs/15-pre-launch.md, part 58.13; D-562). */
class CancelTermsTest extends TestCase
{
    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_the_page_says_the_terms_with_an_example_in_pounds(): void
    {
        $this->assertSame([
            'خلال 3 أيام من دفع العربون: نرد لك العربون كاملاً.',
            'من اليوم 4 إلى اليوم 7: نخصم 5% من سعر المنتج، ونرد لك الباقي من العربون.',
            'بعد اليوم 7: نخصم 10% من سعر المنتج، ونرد لك الباقي من العربون.',
            'الخصم من سعر المنتج وحده، بدون التوصيل. مثال: منتج سعره 4200.00 ج.م وعربونه 2100.00 ج.م، يرجع لك 1890.00 ج.م بعد الخصم الأول، أو 1680.00 ج.م بعد الخصم الثاني.',
            'إذا كان في المنتج عيب صناعة أو تلف بسبب التوصيل: نرد لك كل ما دفعته بدون خصم.',
            'إذا تأخرنا عن المدة المتفق عليها، أو تعذّر توفير المنتج: نرد لك العربون كاملاً.',
            'نوفر المنتج خصيصاً لك من الخليج، لذلك لا يُرجع المنتج السليم بعد استلامه لتغيير الرأي.',
        ], CancelTerms::lines());
        $this->get('/request')->assertOk()->assertSee('إلغاء الطلب الخاص واسترداد العربون')->assertSee('يرجع لك 1890.00 ج.م بعد الخصم الأول');
        $this->get('/en/request')->assertOk()->assertSee('Cancelling a special request')->assertSee('Within 3 days of paying the deposit: we refund the full deposit.')
            ->assertSee('for a product at 4200.00 EGP with a deposit of 2100.00 EGP, you get back 1890.00 EGP after the first fee');
    }

    public function test_a_request_shows_its_own_numbers_and_no_example(): void
    {
        $request = QuoteMessage::sample()->forceFill(['refund_terms' => ['free' => 1, 'to' => 5, 'mid' => 3, 'late' => 20]]);
        $this->assertSame([
            'خلال يوم واحد من دفع العربون: نرد لك العربون كاملاً.',
            'من اليوم 2 إلى اليوم 5: نخصم 3% من سعر المنتج، ونرد لك الباقي من العربون.',
            'بعد اليوم 5: نخصم 20% من سعر المنتج، ونرد لك الباقي من العربون.',
        ], CancelTerms::lines($request));
    }

    public function test_the_example_follows_the_settings(): void
    {
        Setting::write('special_refund_mid_percent', '8');
        Setting::write('special_refund_free_days', '2');
        $this->assertStringContainsString('يرجع لك 1764.00 ج.م بعد الخصم الأول', CancelTerms::lines()[3]);
        $this->assertStringContainsString('خلال يومين من دفعه', CancelTerms::short());
    }

    public function test_the_store_changes_each_language_alone(): void
    {
        $this->signIn();
        $this->get('/admin/content')->assertOk()->assertSee('شروط إلغاء الطلب الخاص')->assertSee('/admin/content/special_cancel_en');
        $this->get('/admin/content/special_cancel')->assertOk()->assertSee('{نسبة الخصم الأول}')->assertSee('باقي الشروط')->assertDontSee('{first fee}');
        $this->get('/admin/content/special_cancel_en')->assertOk()->assertSee('{first fee}')->assertDontSee('{نسبة الخصم الأول}');

        Livewire::test(ContentEdit::class, ['key' => 'special_cancel'])
            ->set('fields.title', 'شروط الإلغاء')
            ->set('fields.more', "• العيب نرد فيه كل المدفوع.\r\n\r\n- سطر   ثانٍ.\r\n")
            ->set('fields.short', 'يُرد العربون خلال {أيام الاسترداد الكامل}.')
            ->call('save')->assertHasNoErrors();
        $this->assertSame(['العيب نرد فيه كل المدفوع.', 'سطر ثانٍ.'], array_slice(CancelTerms::lines(), 3));
        $this->assertSame('يُرد العربون خلال 3 أيام.', CancelTerms::short());
        $this->get('/request')->assertSee('شروط الإلغاء')->assertSee('سطر ثانٍ.')->assertDontSee('لتغيير الرأي');
        $this->get('/en/request')->assertSee('for a change of mind');

        Livewire::test(ContentEdit::class, ['key' => 'special_cancel'])->call('restore', 1);
        $this->get('/request')->assertSee('لتغيير الرأي');
    }

    public function test_a_term_without_its_number_or_with_a_wrong_place_is_refused(): void
    {
        $this->signIn();
        foreach (['special_cancel' => ['{نسبة الخصم الأول}', '{سعر المثال}', '{first fee}'], 'special_cancel_en' => ['{first fee}', '{example price}', '{نسبة الخصم الأول}']] as $key => [$fee, $example, $other]) {
            $text = Content::defaults()[$key]['fields'];
            $form = fn () => Livewire::test(ContentEdit::class, ['key' => $key]);
            $form()->set('fields.mid', str_replace($fee, '5%', $text['mid']))->call('save')->assertHasErrors('fields.mid')->assertSee('ينقص النص: '.$fee.'.');
            // The example is for the page only: each request has its own price.
            $form()->set('fields.free', $text['free'].' '.$example)->call('save')->assertHasErrors('fields.free');
            // The other language's names stay out.
            $form()->set('fields.more', $text['more'].' '.$other)->call('preview')->assertHasErrors('fields.more');
            $form()->set('fields.short', '')->call('save')->assertHasErrors(['fields.short' => 'required']);
            $this->assertSame(1, ContentVersion::query()->where('key', $key)->count());
        }
    }

    public function test_the_first_texts_are_right_in_both_languages(): void
    {
        foreach (['special_cancel' => Language::ARABIC, 'special_cancel_en' => Language::ENGLISH] as $key => $language) {
            foreach (array_keys(CancelTerms::MUST) as $field) {
                $this->assertNull(Places::problem(Content::defaults()[$key]['fields'][$field], CancelTerms::places($field, $language)), $key.' '.$field);
            }
            $this->assertStringNotContainsString('{', Language::in($language, fn () => implode(CancelTerms::lines()).CancelTerms::short()));
        }
    }

    public function test_the_preview_is_the_page_with_the_draft(): void
    {
        $this->signIn();
        foreach (['special_cancel' => 'مسودة <b>العنوان</b>', 'special_cancel_en' => 'Draft title'] as $key => $title) {
            $form = Livewire::test(ContentEdit::class, ['key' => $key])->set('fields.title', $title)->call('preview')->assertHasNoErrors();
            $this->assertStringEndsWith('/admin/content/'.$key.'/preview#cancel', $form->effects['returns'][0]);
            $this->get(route('admin.content.preview', $key))->assertOk()->assertSee($title);
            app()->setLocale(Language::ARABIC);
        }
        $this->get('/request')->assertDontSee('مسودة');
    }
}
