<?php

namespace Tests\Feature;

use App\Enums\MerchantStatus;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Support\Facades\File;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The confirm box on buttons (docs/15-pre-launch.md, part 32, D-468, D-469). */
class ConfirmBoxTest extends TestCase
{
    use MakesOrders;

    private function admin(): void
    {
        $admin = Admin::createPrimary(['email' => 'boss@example.test', 'name' => 'المدير', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_no_view_uses_the_browser_confirm_any_more(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertStringNotContainsString('wire:confirm', $file->getContents(), $file->getRelativePathname());
        }
    }

    public function test_the_admin_screens_ask_before_saving_adding_deleting_and_signing_out(): void
    {
        $this->admin();

        $home = $this->get('/admin')->assertOk();
        $home->assertSee('id="cbox"', false)->assertSee('data-confirm="تسجّل الخروج؟"', false);

        $this->get('/admin/categories')->assertSee('data-confirm="تضيف التصنيف الجديد؟"', false)
            ->assertSee('data-confirm-danger data-confirm-yes="حذف"', false);
        $this->get('/admin/coupons')->assertSee('data-confirm="تضيف الكوبون الجديد؟"', false);
        $this->get('/admin/settings')->assertSee('data-confirm="تحفظ التعديلات؟"', false);
        $this->get('/admin/store/products/create')->assertSee('data-confirm="تحفظ المنتج؟"', false);
        $this->get('/admin/import')->assertSee('data-confirm="ترفع الملف ده', false);
    }

    public function test_shipment_moves_ask_and_the_reason_box_asks_once_more(): void
    {
        $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $this->confirm($order);
        $this->admin();

        $this->get('/admin/orders/'.$order->number)->assertOk()
            ->assertSee('data-confirm="تنقل الشحنة لـ «تم التجهيز»؟"', false);
        $this->ready($order);
        $this->get('/admin/orders/'.$order->number)->assertSee('data-confirm="تنقل الشحنة لـ «تم الشحن»؟"', false);
    }

    public function test_the_merchant_panel_asks_too(): void
    {
        $merchant = Merchant::query()->where('phone', '01033333333')->first() ?? $this->taxedMerchant();
        $merchant->forceFill(['status' => MerchantStatus::Approved])->save();
        $this->actingAs($merchant->users()->sole(), 'merchant');

        $this->get('/merchant')->assertOk()->assertSee('data-confirm="تسجّل الخروج؟"', false);
        $this->get('/merchant/staff/create')->assertOk()->assertSee('data-confirm="تضيف الموظف ده؟', false);
        $this->get('/merchant/password')->assertOk()->assertSee('data-confirm="تغيّر كلمة السر؟"', false);
    }

    public function test_the_store_asks_only_before_signing_out(): void
    {
        $buyer = Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'سارة']);
        $this->actingAs($buyer, 'customer');

        $this->get('/account')->assertOk()->assertSee('data-confirm="تسجّل الخروج؟"', false);
        $page = $this->get('/products/'.Product::query()->visible()->value('id'))->assertOk()->getContent();
        // The one question on the page is the sign out in the phone menu (D-538).
        $this->assertSame(1, substr_count($page, 'data-confirm='), 'nothing on the way to buying asks');
        $this->assertSame(1, substr_count($page, 'data-confirm="تسجّل الخروج؟"'));
    }
}
