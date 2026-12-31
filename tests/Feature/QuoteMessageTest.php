<?php

namespace Tests\Feature;

use App\Content\Content;
use App\Content\Places;
use App\Livewire\Admin\ContentEdit;
use App\Models\Admin;
use App\Models\ContentVersion;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Orders\QuoteMessage;
use App\Orders\SpecialRefund;
use App\Orders\SpecialRequests;
use App\Support\WhatsApp;
use Livewire\Livewire;
use Tests\TestCase;

/** The WhatsApp message with a special request's price, written in /admin/content/special_quote (docs/15-pre-launch.md, part 58.12; D-561). */
class QuoteMessageTest extends TestCase
{
    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function priced(string $price = '4200'): SpecialRequest
    {
        return QuoteMessage::sample()->forceFill(SpecialRequests::offer((int) $price * 100));
    }

    public function test_the_message_says_what_goes_back_in_pounds(): void
    {
        $this->assertSame(implode("\n", [
            'مرحباً أحمد، معك متجر طلبات فريدة بخصوص طلبك رقم 1001: ماكينة قهوة',
            'السعر 4200.00 ج.م، ويُضاف التوصيل إلى البحيرة.',
            'العربون 2100.00 ج.م (50%)، والباقي 2100.00 ج.م عند الاستلام.',
            'يصلك خلال 20 إلى 30 يوماً من دفع العربون.',
            '',
            '*لو ألغيت الطلب بعد دفع العربون:*',
            '• خلال 3 أيام من الدفع: يرجع لك 2100.00 ج.م كاملة.',
            '• من اليوم 4 إلى 7: يرجع لك 1890.00 ج.م (خصم 5% من سعر المنتج).',
            '• بعد اليوم 7: يرجع لك 1680.00 ج.م (خصم 10% من سعر المنتج).',
            '',
            '*يرجع لك كل ما دفعته بدون خصم:*',
            'لو تأخرنا عن الموعد، أو تعذّر توفير المنتج، أو وصلك فيه عيب أو تلف.',
            '',
            '*بعد الاستلام:* المنتج السليم لا يُسترجع.',
            '',
            'الشروط كاملة: '.url('/request#cancel'),
            '',
            'هل تؤكد الطلب؟',
        ]), SpecialRequests::message($this->priced()));
    }

    public function test_the_amounts_are_the_ones_the_cancel_really_gives(): void
    {
        foreach (['4200', '10499', '333'] as $price) {
            $request = $this->priced($price);
            foreach ([0 => 0, 3 => 0, 4 => 5, 7 => 5, 8 => 10] as $days => $percent) {
                $request->forceFill(['deposit_paid' => $request->deposit, 'deposit_paid_on' => now()->display()->subDays($days)->toDateString()]);
                $this->assertSame(SpecialRefund::of($request, SpecialRefund::CHANGED)['refund_due'], SpecialRefund::left($request, $percent), "$price after $days days");
            }
        }

        // A small deposit is never exceeded by the fee.
        Setting::write(SpecialRequests::PERCENT, '6');
        $this->assertStringContainsString('بعد اليوم 7: يرجع لك 0.00 ج.م', SpecialRequests::message($this->priced()));
    }

    public function test_free_delivery_and_an_english_visitor(): void
    {
        Setting::write('free_shipping_from', '4000.000');
        $this->assertStringContainsString('السعر 4200.00 ج.م، والتوصيل إلى البحيرة مجاني.', SpecialRequests::message($this->priced()));
        app()->setLocale('en');
        $this->assertStringContainsString('خلال 3 أيام من الدفع: يرجع لك 2100.00 ج.م كاملة.', SpecialRequests::message($this->priced()));
    }

    public function test_the_store_changes_the_text_and_keeps_its_lines(): void
    {
        $this->signIn();
        $this->get('/admin/content')->assertOk()->assertSee('رسالة سعر الطلب الخاص');
        $this->get('/admin/content/special_quote')->assertOk()->assertSee('{يرجع بعد الخصم الأول}')->assertSee('1890.00 ج.م')->assertSee('مطلوب في النص');
        $this->get('/admin/content/special_quote_en')->assertNotFound();

        $text = str_replace('هل تؤكد الطلب؟', "نسعد   بخدمتك.  \r\n\r\n\r\n\r\nنبدأ؟", Content::field('special_quote', 'message'));
        Livewire::test(ContentEdit::class, ['key' => 'special_quote'])->set('fields.message', $text)->call('save')->assertHasNoErrors()->assertSet('loaded', 2);

        $message = SpecialRequests::message($this->priced());
        $this->assertStringEndsWith("\n\nنسعد بخدمتك.\n\nنبدأ؟", $message);
        $this->assertStringContainsString("ج.م عند الاستلام.\nيصلك خلال", $message);
        $this->assertStringContainsString(rawurlencode('نسعد بخدمتك.'), (string) WhatsApp::link('01000000000', $message));

        // The old text comes back as a new version.
        Livewire::test(ContentEdit::class, ['key' => 'special_quote'])->call('restore', 1);
        $this->assertStringEndsWith('هل تؤكد الطلب؟', SpecialRequests::message($this->priced()));
        $this->assertSame(3, ContentVersion::query()->where('key', 'special_quote')->max('version'));
    }

    public function test_a_text_without_a_number_or_with_a_wrong_place_is_refused(): void
    {
        $this->signIn();
        $text = Content::field('special_quote', 'message');
        $form = Livewire::test(ContentEdit::class, ['key' => 'special_quote']);

        $form->set('fields.message', str_replace('{يرجع بعد الخصم الأول}', '1890', $text))->call('save')->assertHasErrors('fields.message')->assertSee('لم يُحفظ النص. ينقص النص: {يرجع بعد الخصم الأول}.');
        $form->set('fields.message', str_replace('{السعر}', '{السعرر}', $text))->call('save')->assertHasErrors('fields.message')->assertSee('هذا المكان غير معروف هنا: {السعرر}.');
        $form->set('fields.message', str_replace('{السعر}،', '{السعر،', $text))->call('save')->assertHasErrors('fields.message');
        $form->set('fields.message', $text.' }')->call('save')->assertHasErrors('fields.message');
        $form->set('fields.message', '')->call('save')->assertHasErrors(['fields.message' => 'required']);
        $form->set('fields.message', $text.str_repeat('ب', QuoteMessage::MAX))->call('save')->assertHasErrors(['fields.message' => 'max']);
        $form->set('fields.message', str_replace('{السعر}', '', $text))->call('preview')->assertHasErrors('fields.message');
        $this->assertSame(1, ContentVersion::query()->where('key', 'special_quote')->count());

        // The optional ones may go.
        $form->set('fields.message', str_replace([' {اسم العميل}', ' ({نسبة العربون})'], '', $text))->call('save')->assertHasNoErrors();
        $this->assertStringStartsWith('مرحباً، معك متجر طلبات فريدة', SpecialRequests::message($this->priced()));
    }

    public function test_every_place_is_filled_and_what_a_buyer_wrote_is_not_a_place(): void
    {
        $this->assertSame(array_keys(QuoteMessage::PLACES), array_keys(QuoteMessage::values(QuoteMessage::sample())));
        $this->assertNull(Places::problem(Content::field('special_quote', 'message'), QuoteMessage::PLACES));

        $message = SpecialRequests::message($this->priced()->forceFill(['name' => '{السعر}', 'item' => '{رابط الشروط}']));
        $this->assertStringContainsString('مرحباً {السعر}، معك متجر طلبات فريدة بخصوص طلبك رقم 1001: {رابط الشروط}', $message);
    }

    public function test_the_preview_shows_the_draft_only_to_the_admin(): void
    {
        $this->get(route('admin.content.preview', 'special_quote'))->assertRedirect();
        $this->signIn();
        $text = str_replace('هل تؤكد الطلب؟', '<b>مسودة</b>', Content::field('special_quote', 'message'));
        Livewire::test(ContentEdit::class, ['key' => 'special_quote'])->set('fields.message', $text)->call('preview')->assertHasNoErrors();
        $this->get(route('admin.content.preview', 'special_quote'))->assertOk()->assertSee('&lt;b&gt;مسودة&lt;/b&gt;', false)
            ->assertSee('<strong>لو ألغيت الطلب بعد دفع العربون:</strong>', false)->assertSee('1890.00 ج.م');
        $this->get('/admin/content')->assertOk();
        $this->assertStringEndsWith('هل تؤكد الطلب؟', SpecialRequests::message($this->priced()));
    }
}
