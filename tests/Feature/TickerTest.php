<?php

namespace Tests\Feature;

use App\Content\Content;
use App\Livewire\Admin\ContentEdit;
use App\Models\Admin;
use App\Models\ContentVersion;
use App\Models\Product;
use Livewire\Livewire;
use Tests\TestCase;

/** The moving bar under the store's header, written in /admin/content/ticker (docs/15-pre-launch.md, part 47; D-531). */
class TickerTest extends TestCase
{
    private const BAR = '<section class="ticker"';

    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_the_store_has_no_bar_until_a_text_is_written(): void
    {
        $this->get('/')->assertOk()->assertDontSee(self::BAR, false);
        $this->assertSame([], Content::ticker());
    }

    public function test_the_texts_screen_has_the_bar_and_its_five_lines(): void
    {
        $this->signIn();
        $this->get('/admin/content')->assertOk()->assertSee('الشريط المتحرك');
        $this->get('/admin/content/ticker')->assertOk()->assertSee('الخبر أو العرض 1')->assertSee('الخبر أو العرض 5')
            ->assertSee('إذا تُركت الخانات الخمس فارغة يختفي الشريط.');
    }

    public function test_a_saved_text_moves_on_every_store_page(): void
    {
        $this->signIn();
        Livewire::test(ContentEdit::class, ['key' => 'ticker'])
            ->set('fields.line_1', 'خصم 10% على الخلاطات')->set('fields.line_3', 'التوصيل لكل المحافظات')
            ->call('save')->assertHasNoErrors();

        $this->assertSame(['خصم 10% على الخلاطات', 'التوصيل لكل المحافظات'], Content::ticker());
        foreach (['/', '/products', '/cart', '/track', '/contact'] as $page) {
            $this->get($page)->assertOk()->assertSee(self::BAR, false)->assertSee('خصم 10% على الخلاطات')->assertSee('التوصيل لكل المحافظات');
        }
        $this->followingRedirects()->get('/products/'.Product::first()->id)->assertSee(self::BAR, false);
        // Read once by a screen reader, however many copies fill the bar.
        $this->assertSame(1, preg_match_all('/<li\s*>خصم 10% على الخلاطات<\/li>/u', explode('<ul aria-hidden="true">', $this->get('/')->getContent())[0]));
        // Not on the panels.
        $this->get('/admin/content')->assertDontSee(self::BAR, false);
    }

    public function test_the_bar_sits_between_the_header_and_the_banner(): void
    {
        Content::save('ticker', ['fields' => ['line_1' => 'عرض الجمعة']], null);
        $this->get('/')->assertOk()->assertSeeInOrder(['</header>', self::BAR, '<main'], false);
        $this->get('/products')->assertOk()->assertSeeInOrder(['</header>', self::BAR, '<main'], false);
    }

    public function test_emptying_every_line_hides_the_bar_and_an_old_version_brings_it_back(): void
    {
        $this->signIn();
        $form = Livewire::test(ContentEdit::class, ['key' => 'ticker'])->set('fields.line_1', 'عرض الجمعة')->call('save')->assertHasNoErrors();
        $form->set('fields.line_1', '  ')->call('save')->assertHasNoErrors();
        $this->get('/')->assertDontSee(self::BAR, false);

        $form->call('restore', 2);
        $this->get('/')->assertSee(self::BAR, false)->assertSee('عرض الجمعة');
        $this->assertSame(4, ContentVersion::query()->where('key', 'ticker')->max('version'));
    }

    public function test_the_text_is_plain_and_has_a_limit(): void
    {
        $this->signIn();
        Livewire::test(ContentEdit::class, ['key' => 'ticker'])->set('fields.line_1', str_repeat('ب', 161))
            ->call('save')->assertHasErrors(['fields.line_1' => 'max']);
        Livewire::test(ContentEdit::class, ['key' => 'ticker'])->set('fields.line_1', '<b>عرض</b>')->call('save')->assertHasNoErrors();
        $this->get('/')->assertSee('&lt;b&gt;عرض&lt;/b&gt;', false)->assertDontSee('<b>عرض</b>', false);
    }

    public function test_the_preview_shows_the_draft_only_to_the_admin(): void
    {
        $this->signIn();
        Livewire::test(ContentEdit::class, ['key' => 'ticker'])->set('fields.line_1', 'لم يُحفظ بعد هنا')->call('preview');
        $this->get(route('admin.content.preview', 'ticker'))->assertOk()->assertSee(self::BAR, false)->assertSee('لم يُحفظ بعد هنا');
        $this->get('/')->assertDontSee(self::BAR, false);
    }
}
