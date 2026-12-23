<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Arabic error pages in the frame of where they happen (docs/10-testing.md, BUG-006, D-172),
 * and "tax included" only for taxed products (D-173).
 */
class ErrorPagesTest extends TestCase
{
    use MakesOrders;

    public function test_a_missing_store_page_is_arabic_in_the_store_frame(): void
    {
        foreach (['/no-such-page', '/products/999999', '/c/no-such-category'] as $url) {
            $this->get($url)->assertNotFound()
                ->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false)
                ->assertSee('لم نجد الصفحة')->assertSee('href="'.route('home').'"', false)
                ->assertSee('ابحث عن منتج')
                ->assertDontSee('Not Found');
        }
    }

    public function test_a_staff_account_is_told_which_permission_it_lacks(): void
    {
        $merchant = $this->taxedMerchant();
        $staff = $merchant->users()->create(['name' => 'فهد', 'email' => 'staff@example.test', 'phone' => '01059999999', 'password' => 'secret123', 'permissions' => ['products']]);
        $staff->forceFill(['is_primary' => false])->save();
        $this->actingAs($staff, 'merchant');

        $this->get('/merchant/orders')->assertForbidden()
            ->assertSee('غير مسموح')->assertSee('ليست لديك صلاحية الطلبات. اطلبها من صاحب الحساب.')
            ->assertSee('رئيسية اللوحة')->assertSee('href="'.route('merchant.home').'"', false)
            ->assertSee('منتجاتي')->assertDontSee('href="'.route('merchant.orders').'"', false)
            ->assertDontSee('Forbidden');
        $this->get('/merchant/store')->assertForbidden()->assertSee('ليست لديك صلاحية بيانات المتجر.');
        $this->get('/merchant/staff')->assertForbidden()->assertSee('هذه الصفحة لصاحب الحساب فقط.');
        $this->get('/merchant/no-such-page')->assertNotFound()->assertSee('لم نجد الصفحة')->assertSee('رئيسية اللوحة');
    }

    public function test_panel_pages_without_an_account_have_no_menu(): void
    {
        $this->get('/merchant/no-such-page')->assertNotFound()
            ->assertSee('لم نجد الصفحة')->assertSee('لوحة التاجر')->assertSee('href="'.route('merchant.home').'"', false)
            ->assertDontSee('pside', false)->assertDontSee('تسجيل الخروج');
        $this->get('/admin/no-such-page')->assertNotFound()->assertSee('لوحة الإدارة')->assertDontSee('pside', false);
    }

    public function test_a_missing_admin_page_keeps_the_admin_menu(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);

        $this->actingAs($admin, 'admin')->get('/admin/orders/99999')->assertNotFound()
            ->assertSee('لم نجد الصفحة')->assertSee('href="'.route('admin.home').'"', false)
            ->assertSee('href="'.route('admin.merchants').'"', false)->assertSee('تسجيل الخروج');
    }

    public function test_server_errors_use_the_plain_frame(): void
    {
        config(['app.debug' => false]);
        Route::get('/boom', fn () => throw new RuntimeException('secret detail'));
        Route::middleware('web')->get('/admin/boom', fn () => throw new RuntimeException('secret detail'));
        Route::get('/expired', fn () => abort(419));

        $this->get('/boom')->assertStatus(500)->assertSee('حدث خطأ لدينا')->assertSee('href="'.route('home').'"', false)
            ->assertDontSee('secret detail')->assertDontSee('ابحث عن منتج');
        $this->get('/admin/boom')->assertStatus(500)->assertSee('لوحة الإدارة')->assertSee('رئيسية اللوحة');
        $this->get('/expired')->assertStatus(419)->assertSee('انتهت صلاحية الصفحة');
    }

    public function test_tax_included_shows_only_for_a_taxed_merchant(): void
    {
        $taxed = $this->taxedMerchant();
        $this->followingRedirects()->get('/products/TF-POT')->assertSee('169.86')->assertSee('شامل الضريبة');

        $taxed->forceFill(['tax_enabled' => false])->save();
        $this->app->forgetScopedInstances(); // the catalog is read once per request
        $this->followingRedirects()->get('/products/TF-POT')->assertSee('149.00')->assertDontSee('شامل الضريبة');
    }
}
