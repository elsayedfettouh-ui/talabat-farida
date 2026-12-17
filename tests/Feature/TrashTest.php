<?php

namespace Tests\Feature;

use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Coupons;
use App\Livewire\Admin\PayoutShow;
use App\Livewire\Admin\Trash;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\MerchantPayout;
use App\Models\Product;
use App\Payments\Payouts;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The trash (docs/15-pre-launch.md, part 33, D-470, D-471). */
class TrashTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        $admin = Admin::query()->create(['email' => 'boss@example.test', 'name' => 'المدير', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_a_deleted_product_waits_in_the_trash_and_comes_back(): void
    {
        $product = Product::query()->visible()->orderBy('id')->firstOrFail();
        $this->get('/products/'.$product->id)->assertOk();
        $product->delete();
        $this->app->forgetScopedInstances();
        $this->get('/products/'.$product->id)->assertNotFound();

        $this->get('/admin/trash')->assertOk()->assertSee('سلة المحذوفات')->assertSee($product->name)->assertSee('استرجاع');
        Livewire::test(Trash::class)->call('restore', 'products', $product->id)->assertDispatched('toast');

        $this->assertFalse($product->fresh()->trashed());
        $this->app->forgetScopedInstances();
        $this->get('/products/'.$product->id)->assertOk();
        $this->assertTrue(AdminLog::query()->whereIn('action', ['store_product.restore', 'product.restore'])->exists());
        // No "for good" for products: old orders point at them.
        Livewire::test(Trash::class)->assertDontSee('حذف نهائي');
    }

    public function test_a_product_waits_for_its_category(): void
    {
        $product = Product::query()->visible()->orderBy('id')->firstOrFail();
        $category = $product->category;
        $product->delete();
        Product::query()->where('category_id', $category->id)->get()->each->delete();
        $category->delete();

        Livewire::test(Trash::class)->call('restore', 'products', $product->id)
            ->assertSet('error', 'لا يمكن استرجاع «'.$product->name.'» لأن تصنيفه محذوف. استرجع التصنيف أولًا.');
        $this->assertTrue($product->fresh()->trashed());

        Livewire::test(Trash::class)->set('tab', 'categories')->assertSee($category->name)->assertDontSee('حذف نهائي')
            ->call('purge', 'categories', $category->id)->assertSet('error', 'لا يمكن حذف «'.$category->name.'» نهائيًا لأن منتجات تتبعه، حتى لو كانت محذوفة.');
        Livewire::test(Trash::class)->call('restore', 'categories', $category->id);
        Livewire::test(Trash::class)->call('restore', 'products', $product->id)->assertSet('error', null);
        $this->assertFalse($product->fresh()->trashed());
    }

    public function test_an_empty_category_can_go_for_good_and_frees_its_link(): void
    {
        Livewire::test(Categories::class)->set('name', 'هدايا')->set('slug', 'gifts')->set('sort_order', '9')->call('save')->assertHasNoErrors();
        $category = Category::query()->where('slug', 'gifts')->sole();
        Livewire::test(Categories::class)->call('delete', $category->id)->assertHasNoErrors();
        $this->assertTrue($category->fresh()->trashed());

        Livewire::test(Categories::class)->set('name', 'هدايا 2')->set('slug', 'gifts')->set('sort_order', '9')->call('save')
            ->assertHasErrors(['slug'])->assertSee('هذا الرابط لتصنيف في سلة المحذوفات');

        Livewire::test(Trash::class)->set('tab', 'categories')->assertSee('حذف نهائي')->call('purge', 'categories', $category->id)->assertDispatched('toast');
        $this->assertNull(Category::withTrashed()->find($category->id));
        $this->assertTrue(AdminLog::query()->where('action', 'category.purge')->exists());
        Livewire::test(Categories::class)->set('name', 'هدايا 2')->set('slug', 'gifts')->set('sort_order', '9')->call('save')->assertHasNoErrors();
    }

    public function test_a_coupon_comes_back_or_goes_for_good(): void
    {
        $coupon = Coupon::query()->forceCreate(['code' => 'EID10', 'type' => 'percent', 'value' => '10', 'starts_at' => now()->subDay(), 'is_active' => true]);
        Livewire::test(Coupons::class)->call('delete', $coupon->id)->assertHasNoErrors();
        $this->assertNull(Coupon::query()->where('code', 'EID10')->first(), 'checkout does not see it');

        Livewire::test(Coupons::class)->call('startNew')->set('code', 'EID10')->set('type', 'percent')->set('value', '5')
            ->set('starts_at', now()->display()->format('Y-m-d\TH:i'))->call('save')->assertSee('هذا الكود لكوبون في سلة المحذوفات');

        Livewire::test(Trash::class)->set('tab', 'coupons')->assertSee('EID10')->call('restore', 'coupons', $coupon->id);
        $this->assertFalse($coupon->fresh()->trashed());
        $this->assertTrue(AdminLog::query()->where('action', 'coupon.restore')->exists());

        $coupon->delete();
        Livewire::test(Trash::class)->call('purge', 'coupons', $coupon->id);
        $this->assertNull(Coupon::withTrashed()->find($coupon->id));
        // Only categories and coupons go for good.
        Livewire::test(Trash::class)->call('purge', 'products', Product::query()->value('id'));
        $this->assertSame(0, Product::onlyTrashed()->count());
    }

    public function test_a_deleted_payout_leaves_the_statement_until_it_comes_back(): void
    {
        $merchant = $this->taxedMerchant();
        Livewire::test(PayoutShow::class, ['merchant' => $merchant])
            ->call('add')->set('amount', '120.5')->set('paid_on', now()->display()->format('Y-m-d'))->call('save')->assertHasNoErrors();
        $payout = MerchantPayout::query()->sole();
        $with = Payouts::statement($merchant->fresh())['balance'];

        Livewire::test(PayoutShow::class, ['merchant' => $merchant->fresh()])->call('delete', $payout->id);
        $this->assertTrue($payout->fresh()->trashed());
        $this->assertNotSame($with, Payouts::statement($merchant->fresh())['balance']);
        $this->assertCount(0, Payouts::statement($merchant->fresh())['movements']);

        Livewire::test(Trash::class)->set('tab', 'payouts')->assertSee('بيت القدور')->assertSee('120.50')->assertDontSee('حذف نهائي')
            ->call('restore', 'payouts', $payout->id);
        $this->assertSame($with, Payouts::statement($merchant->fresh())['balance']);
        $this->assertTrue(AdminLog::query()->where('action', 'payout.restored')->exists());
    }

    public function test_only_the_admin_opens_the_trash(): void
    {
        auth('admin')->logout();
        $this->get('/admin/trash')->assertRedirect();
    }
}
