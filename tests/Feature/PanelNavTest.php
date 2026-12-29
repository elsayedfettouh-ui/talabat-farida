<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The panel menu in groups with icons, and the drawer up to 1024px (docs/19-panels-redesign-2.md, parts 4 and 6, D-369 to D-374). */
class PanelNavTest extends TestCase
{
    use MakesOrders, RefreshDatabase;

    public function test_the_admin_menu_comes_in_its_groups_and_order(): void
    {
        $html = $this->admin()->get('/admin')->assertOk()->getContent();

        $this->assertSeeInOrderHtml($html, [
            'الرئيسية', 'الطلبات', 'طلبات خاصة',
            'المراجعة', 'التجار', 'مراجعة المنتجات', 'طلبات المخزون', 'طلبات الإرجاع', 'التقييمات',
            'منتجاتنا', 'منتجات طلبات فريدة', 'التصنيفات', 'نقص المخزون', 'الرفع من Excel',
            'المالية', 'التقارير', 'المستحقات', 'الكوبونات',
            'المشترون', 'تنبيهات التوفر',
            'إعدادات المتجر', 'الشحن', 'النصوص', 'الإعدادات', 'الموظفون', 'السجل', 'سلة المحذوفات',
        ]);
        $this->assertStringContainsString('href="'.route('admin.low-stock').'"', $html);
        $this->assertSame(23, substr_count($this->menu($html), '<li><a href='));
        $this->assertSame(23 + 1, substr_count($this->menu($html), '<svg class="ic"'), 'Every item has its icon, and the close button one more.');
    }

    public function test_the_open_page_is_marked_in_the_menu(): void
    {
        $html = $this->admin()->get('/admin/low-stock')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~href="'.preg_quote(route('admin.low-stock'), '~').'"\s+aria-current="page"~', $html);
    }

    public function test_the_merchant_menu_ends_with_account_and_terms(): void
    {
        $merchant = $this->taxedMerchant();
        $html = $this->actingAs($merchant->users()->where('is_primary', true)->first(), 'merchant')->get('/merchant')->assertOk()->getContent();

        $this->assertSeeInOrderHtml($html, ['منتجاتي', 'نقص المخزون', 'المالية', 'التقرير', 'المستحقات', 'متجري', 'بيانات المتجر', 'الموظفون', 'حسابي', 'شروط البيع']);
        $this->assertStringContainsString('href="'.route('merchant.low-stock').'"', $html);
    }

    public function test_staff_without_reports_do_not_see_the_low_stock_or_money_links(): void
    {
        $merchant = $this->taxedMerchant();
        $staff = $merchant->users()->create(['name' => 'فهد', 'email' => 'staff@example.test', 'phone' => '01059999999', 'password' => 'secret123', 'permissions' => ['products']]);
        $html = $this->actingAs($staff, 'merchant')->get('/merchant')->assertOk()->getContent();

        $this->assertStringNotContainsString('href="'.route('merchant.low-stock').'"', $html);
        $this->assertStringNotContainsString(__('merchant.nav.groups.money'), $this->menu($html));
        $this->assertStringNotContainsString(__('merchant.nav.groups.store'), $this->menu($html));
        $this->assertStringContainsString(__('merchant.nav.products'), $this->menu($html));
    }

    public function test_the_drawer_has_a_close_button_and_no_inline_script(): void
    {
        $html = $this->admin()->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('data-drawer-open', $html);
        $this->assertStringContainsString('aria-controls="pside"', $html);
        $this->assertStringContainsString('aria-label="'.__('admin.nav.close').'"', $html);
        $this->assertStringContainsString('<div class="pside-backdrop" data-drawer-close></div>', $html);
        $this->assertStringNotContainsString('onclick=', $html);
    }

    public function test_order_lists_show_status_and_total_after_the_number(): void
    {
        $html = $this->admin()->get('/admin/orders')->assertOk()->getContent();
        $this->assertSeeInOrderHtml($html, ['<th>'.__('admin.orders.number').'</th>', '<th>'.__('admin.status').'</th>', '<th>'.__('admin.orders.total').'</th>', '<th>'.__('admin.date').'</th>']);

        auth('admin')->logout();
        $merchant = $this->taxedMerchant();
        $html = $this->actingAs($merchant->users()->where('is_primary', true)->first(), 'merchant')->get('/merchant/orders')->assertOk()->getContent();
        $this->assertSeeInOrderHtml($html, ['<th>'.__('merchant.orders.number').'</th>', '<th>'.__('admin.status').'</th>', '<th>'.__('panel.orders.total').'</th>', '<th>'.__('admin.date').'</th>']);
    }

    private function admin(): static
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);

        return $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function menu(string $html): string
    {
        $this->assertSame(1, preg_match('~<nav class="pside".*?</nav>~s', $html, $m));

        return $m[0];
    }

    /** @param  list<string>  $texts */
    private function assertSeeInOrderHtml(string $html, array $texts): void
    {
        $at = 0;
        foreach ($texts as $text) {
            $found = strpos($html, $text, $at);
            $this->assertNotFalse($found, 'Not found in order: '.$text);
            $at = $found + strlen($text);
        }
    }
}
