<?php

namespace Tests\Feature;

use App\Livewire\Admin\ContentEdit;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\Settings;
use App\Livewire\Merchant\Account;
use App\Livewire\Merchant\StoreData;
use App\Models\Admin;
use App\Models\Merchant;
use App\Models\Product;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** "رجوع" at the top of the inner panel pages and "تجاهل" beside save (docs/15-pre-launch.md, part 46, D-528). */
class BackAndDiscardTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    /** The page has one way back, to $back (or none), and "discard" only beside the form it belongs to. */
    private function check(string $url, ?string $back, bool $discard): void
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame($back === null ? 0 : 1, preg_match_all('/<a [^>]*href="([^"]+)" data-back/', $html, $m), $url);
        if ($back !== null) {
            $this->assertSame($back, html_entity_decode($m[1][0]), $url);
        }
        $this->assertSame($discard ? 1 : 0, substr_count($html, 'type="button" data-discard>'), $url);
        $this->assertSame($discard ? 1 : 0, preg_match_all('/<form [^>]*data-edit/', $html), $url);
        // The question runs on every page with the side menu.
        $this->assertSame(substr_count($html, 'id="pside"'), substr_count($html, "addEventListener('form-saved'"), $url.': the unsaved question');
    }

    public function test_the_admin_pages_have_a_way_back_and_the_big_forms_a_discard(): void
    {
        $this->admin();
        $product = Product::query()->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->firstOrFail();

        $this->check('/admin/store/products', null, false);
        $this->check('/admin/store/products/create', route('admin.store.products'), true);
        $this->check('/admin/store/products/'.$product->id.'/edit', route('admin.store.products'), true);
        $this->check('/admin/stock/'.$product->variants()->value('id'), route('admin.store.products.edit', $product), false);
        $this->check('/admin/content/about', route('admin.content'), true);
        $this->check('/admin/staff/create', route('admin.staff'), true);
        $this->check('/admin/settings', null, true);
        $this->check('/admin/notifications', route('admin.home'), false);
    }

    public function test_the_merchant_pages_have_them_too(): void
    {
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $this->actingAs(Merchant::query()->find($merchant->id)->users()->sole(), 'merchant');

        $this->check('/merchant/products', null, false);
        $this->check('/merchant/products/create', route('merchant.products'), true);
        $this->check('/merchant/products/'.$product->id, route('merchant.products'), false);
        $this->check('/merchant/products/'.$product->id.'/edit', route('merchant.products.show', $product), true);
        $this->check('/merchant/store/changes', route('merchant.store'), true);
        $this->check('/merchant/store', null, true);
        $this->check('/merchant/staff/create', route('merchant.staff'), true);
        $this->check('/merchant/account', null, true);
        $this->check('/merchant/password', route('merchant.account'), false);
        $this->check('/merchant/notifications', route('merchant.home'), false);
    }

    public function test_a_save_that_stays_on_the_page_ends_the_unsaved_question(): void
    {
        $this->admin();
        Livewire::test(ContentEdit::class, ['key' => 'about'])->set('fields.description', 'وصف جديد')->call('save')->assertHasNoErrors()->assertDispatched('form-saved');
        Livewire::test(ContentEdit::class, ['key' => 'about'])->set('fields.description', ' ')->call('save')->assertHasErrors()->assertNotDispatched('form-saved');
        Livewire::test(Settings::class)->call('save')->assertHasNoErrors()->assertDispatched('form-saved');
        // A refused save keeps it.
        Livewire::test(ProductForm::class)->call('save')->assertHasErrors('name')->assertNotDispatched('form-saved');

        $merchant = $this->taxedMerchant();
        $this->actingAs(Merchant::query()->find($merchant->id)->users()->sole(), 'merchant');
        Livewire::test(StoreData::class)->set('contact_name', 'سيد')->set('city', 'القاهرة')->set('phone', '01012345678')->set('email', 'shop@example.test')->call('save')->assertHasNoErrors()->assertDispatched('form-saved');
        Livewire::test(Account::class)->set('name', 'سيد')->set('phone', '01012345679')->call('save')->assertHasNoErrors()->assertDispatched('form-saved');
    }

    public function test_the_store_pages_do_not_ask(): void
    {
        $this->get('/')->assertOk()->assertDontSee("addEventListener('form-saved'", false);
    }
}
