<?php

namespace Tests\Feature;

use App\Livewire\Admin\ContentEdit;
use App\Models\Admin;
use App\Models\ContentVersion;
use App\Models\Product;
use App\Models\Setting;
use Livewire\Livewire;
use Tests\TestCase;

/** The floating WhatsApp button's messages from /admin/content (docs/15-pre-launch.md, part 28; D-444 to D-446). */
class WhatsAppTextsTest extends TestCase
{
    private function signIn(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function href(string $text): string
    {
        return 'href="https://wa.me/201012345678?text='.rawurlencode($text).'"';
    }

    public function test_the_texts_screen_lists_the_whatsapp_page(): void
    {
        $this->signIn();
        $this->get('/admin/content')->assertOk()->assertSee('رسائل زر الواتساب');
        $this->get('/admin/content/whatsapp')->assertOk()
            ->assertSee('الرسالة العامة')->assertSee('رسالة صفحة المنتج')
            ->assertSee('يُضاف اسم المنتج بعد الرسالة، ثم رابطه في سطر مستقل.');
        Livewire::test(ContentEdit::class, ['key' => 'whatsapp'])->assertSet('fields.general', 'مرحباً، لدي استفسار عن متجر طلبات فريدة.');
    }

    public function test_saved_messages_go_into_the_button_links(): void
    {
        Setting::write('contact_whatsapp', '01012345678');
        $this->signIn();

        Livewire::test(ContentEdit::class, ['key' => 'whatsapp'])
            ->set('fields.general', 'أهلاً، عندي سؤال.')
            ->set('fields.product', 'أهلاً، عندي سؤال عن:')
            ->call('save')->assertHasNoErrors();

        $this->assertSame(2, ContentVersion::query()->where('key', 'whatsapp')->max('version'));
        $this->get('/')->assertSee($this->href('أهلاً، عندي سؤال.'), false);

        $product = Product::first();
        $this->followingRedirects()->get('/products/'.$product->id)
            ->assertSee($this->href('أهلاً، عندي سؤال عن: '.$product->name."\n".url('/products/'.$product->id)), false);
    }

    public function test_an_empty_message_falls_back_to_the_first_text(): void
    {
        Setting::write('contact_whatsapp', '01012345678');
        $this->signIn();

        // One at a time: a page with no text at all is refused, as on every texts page (part 13.3).
        Livewire::test(ContentEdit::class, ['key' => 'whatsapp'])->set('fields.general', '')->call('save')->assertHasNoErrors();
        $this->get('/')->assertSee($this->href('مرحباً، لدي استفسار عن متجر طلبات فريدة.'), false);

        Livewire::test(ContentEdit::class, ['key' => 'whatsapp'])->set('fields.general', 'أهلاً.')->set('fields.product', '')->call('save')->assertHasNoErrors();
        $product = Product::first();
        $this->followingRedirects()->get('/products/'.$product->id)
            ->assertSee($this->href('مرحباً، لدي استفسار عن هذا المنتج: '.$product->name."\n".url('/products/'.$product->id)), false);
    }

    public function test_a_message_over_300_letters_is_refused(): void
    {
        $this->signIn();

        Livewire::test(ContentEdit::class, ['key' => 'whatsapp'])
            ->set('fields.general', str_repeat('ب', 301))
            ->call('save')->assertHasErrors(['fields.general' => 'max']);
        $this->assertSame(1, ContentVersion::query()->where('key', 'whatsapp')->max('version'));
    }

    public function test_the_preview_opens_the_home_page_with_the_draft(): void
    {
        Setting::write('contact_whatsapp', '01012345678');
        $this->signIn();

        Livewire::test(ContentEdit::class, ['key' => 'whatsapp'])->set('fields.general', 'رسالة لم تُحفظ.')->call('preview');
        $this->get(route('admin.content.preview', 'whatsapp'))->assertOk()->assertSee($this->href('رسالة لم تُحفظ.'), false);
        $this->get('/')->assertDontSee($this->href('رسالة لم تُحفظ.'), false);
    }
}
