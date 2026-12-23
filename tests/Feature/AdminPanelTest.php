<?php

namespace Tests\Feature;

use App\Admin\Audit;
use App\Admin\ProductData;
use App\Enums\CommissionType;
use App\Enums\DocumentType;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Livewire\Admin\Categories;
use App\Livewire\Admin\LogList;
use App\Livewire\Admin\MerchantShow;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\ProductList;
use App\Livewire\Admin\ProductReview;
use App\Livewire\Admin\RevisionReview;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Shipping;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/** The super admin panel (docs/08-admin.md). */
class AdminPanelTest extends TestCase
{
    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
    }

    private function signIn(): void
    {
        $this->actingAs($this->admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function merchant(MerchantStatus $status = MerchantStatus::Pending, string $phone = '01051234567'): Merchant
    {
        $merchant = new Merchant([
            'trade_name' => 'متجر الأواني', 'contact_name' => 'سارة', 'phone' => $phone, 'email' => $phone.'@example.test',
            'cr_number' => '1010123456', 'iban' => 'EG380019000500000000263180002', 'city' => 'القاهرة',
        ]);
        $merchant->forceFill(['status' => $status])->save();
        $merchant->users()->create(['name' => 'سارة', 'email' => $phone.'@example.test', 'phone' => $phone, 'password' => 'secret123'])
            ->forceFill(['is_primary' => true])->save();

        return $merchant;
    }

    private function product(Merchant $merchant, ProductStatus $status = ProductStatus::Pending, string $sku = 'TF-0500', string $price = '50.000'): Product
    {
        $product = new Product(['category_id' => Category::first()->id, 'name' => 'إبريق شاي', 'description' => 'إبريق للتجربة', 'weight' => '1.500']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => $status])->save();
        $product->variants()->create(['sku' => $sku, 'price' => $price, 'qty' => 5]);
        $product->images()->create(['path' => 'demo/art/kettle.svg', 'position' => 0]);

        return $product;
    }

    /** A store page read fresh, as a new request would (the catalog is per request). */
    private function page(string $url)
    {
        $this->app->forgetScopedInstances();

        return $this->followingRedirects()->get($url);
    }

    private function jpg(string $name = 'a.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 400, 400);
    }

    public function test_only_the_admin_opens_the_panel(): void
    {
        $merchant = $this->merchant();
        $merchant->documents()->create(['type' => DocumentType::Identity, 'path' => 'merchant-documents/x/id.pdf', 'original_name' => 'id.pdf', 'size' => 10]);
        Storage::disk('local')->put('merchant-documents/x/id.pdf', '%PDF-1.4');
        $urls = ['/admin/merchants', '/admin/merchants/'.$merchant->id, '/admin/merchants/'.$merchant->id.'/documents/id', '/admin/products',
            '/admin/store/products', '/admin/store/products/create', '/admin/categories', '/admin/customers', '/admin/logs', '/admin/settings'];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        Auth::guard('merchant')->login(MerchantUser::first());
        Auth::guard('customer')->login(Customer::create(['phone' => '01012345678']));
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $this->signIn();
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/merchants/'.$merchant->id.'/documents/cr')->assertNotFound();
        $this->get('/admin/merchants/'.Merchant::where('is_owner', true)->value('id'))->assertNotFound();
    }

    public function test_home_counts_what_waits(): void
    {
        $merchant = $this->merchant(MerchantStatus::Approved);
        $this->product($merchant);
        $this->merchant(MerchantStatus::Pending, '01059999999');
        $this->signIn();

        $this->get('/admin')->assertOk()
            ->assertSee('تاجر واحد بانتظار المراجعة')
            ->assertSee('منتج جديد واحد')
            ->assertSee('لا توجد تعديلات')
            ->assertSee(route('admin.merchants', ['status' => 'pending']), false);
    }

    public function test_merchant_approve_reject_suspend_and_reactivate(): void
    {
        $merchant = $this->merchant();
        $product = $this->product($merchant, ProductStatus::Approved);
        $this->signIn();

        Livewire::test(MerchantShow::class, ['merchant' => $merchant])->call('ask', 'reject')->set('reason', 'قصير')->call('reject')->assertHasErrors('reason');
        Livewire::test(MerchantShow::class, ['merchant' => $merchant])->call('approve')->assertDispatched('toast');
        $this->assertSame(MerchantStatus::Approved, $merchant->fresh()->status);
        $this->assertNotNull($merchant->fresh()->approved_at);
        $this->page('/products/TF-0500')->assertOk();

        // A second approve finds the status moved and changes nothing.
        Livewire::test(MerchantShow::class, ['merchant' => $merchant])->call('approve')->assertHasErrors('state');
        $this->assertSame(1, AdminLog::where('action', 'merchant.approve')->count());

        Livewire::test(MerchantShow::class, ['merchant' => $merchant->fresh()])->call('ask', 'suspend')->set('reason', 'شكاوى كثيرة من العملاء')->call('suspend');
        $this->assertSame(MerchantStatus::Suspended, $merchant->fresh()->status);
        $this->page('/products/TF-0500')->assertNotFound();

        Auth::guard('merchant')->login($merchant->users()->first());
        $this->get('/merchant/status')->assertSee('حسابك موقوف')->assertSee('شكاوى كثيرة من العملاء');

        Livewire::test(MerchantShow::class, ['merchant' => $merchant->fresh()])->call('reactivate');
        $this->assertSame(MerchantStatus::Approved, $merchant->fresh()->status);
        $this->assertNull($merchant->fresh()->rejection_reason);
        $this->page('/products/TF-0500')->assertOk();

        $other = $this->merchant(MerchantStatus::Pending, '01058888888');
        Livewire::test(MerchantShow::class, ['merchant' => $other])->call('ask', 'reject')->set('reason', 'الهوية غير واضحة')->call('reject');
        $this->assertSame(MerchantStatus::Rejected, $other->fresh()->status);
        $this->assertSame('الهوية غير واضحة', $other->fresh()->rejection_reason);

        $log = AdminLog::where('action', 'merchant.suspend')->sole();
        $this->assertSame($this->admin->id, $log->admin_id);
        $this->assertSame(['قيد المراجعة', 'مقبول'], AdminLog::where('action', 'merchant.approve')->sole()->changes['الحالة']);
        $this->assertSame('شكاوى كثيرة من العملاء', $log->reason);
        $this->get('/admin/logs')->assertSee('إيقاف تاجر')->assertSee('شكاوى كثيرة من العملاء');
        $this->assertSame(4, AdminLog::count());
        $this->assertSame($product->id, $product->fresh()->id);
    }

    public function test_every_log_action_has_a_filter_type(): void
    {
        // docs/10-testing.md, BUG-007: payout rows had no type to filter by.
        $groups = __('admin.logs.groups');
        foreach (array_keys(__('admin.logs.actions')) as $action) {
            $this->assertArrayHasKey(strtok($action, '.'), $groups, $action);
        }

        $this->signIn();
        $merchant = $this->merchant(MerchantStatus::Approved, '01057777777');
        Audit::record('payout.created', $merchant, ['استلام من التاجر' => [null, '17.80']], 'TRX-1');
        Audit::record('merchant.approve', $merchant, ['الحالة' => ['ينتظر', 'معتمد']]);

        Livewire::test(LogList::class)->set('group', 'payout')
            ->assertSee('تسجيل حركة مستحقات')->assertSee('TRX-1')->assertDontSee('موافقة على تاجر');
    }

    public function test_product_approve_with_commission_then_suspend(): void
    {
        $merchant = $this->merchant(MerchantStatus::Approved);
        $product = $this->product($merchant);
        Setting::write('default_commission_type', 'percent');
        Setting::write('default_commission_value', '12.500');
        $this->signIn();

        $this->page('/products/TF-0500')->assertNotFound();
        $component = Livewire::test(ProductReview::class, ['product' => $product])
            ->assertSet('commission_type', 'percent')->assertSet('commission_value', '12.5');
        $component->set('commission_value', '150')->call('approve')->assertHasErrors('commission_value');
        $component->set('commission_value', '10')->call('approve')->assertHasNoErrors();

        $product->refresh();
        $this->assertSame(ProductStatus::Approved, $product->status);
        $this->assertSame(CommissionType::Percent, $product->commission_type);
        $this->assertSame('10.000', $product->commission_value);
        $this->page('/products/TF-0500')->assertOk()->assertSee('إبريق شاي');
        $this->assertSame([null, '10%'], AdminLog::where('action', 'product.approve')->sole()->changes['العمولة']);

        Livewire::test(ProductReview::class, ['product' => $product])->set('commission_type', 'fixed')->set('commission_value', '5.5')->call('saveCommission');
        $this->assertSame('5.500', $product->fresh()->commission_value);

        Livewire::test(ProductReview::class, ['product' => $product->fresh()])->call('ask', 'suspend')->set('reason', 'الصور غير مطابقة')->call('suspend');
        $this->assertSame(ProductStatus::Suspended, $product->fresh()->status);
        $this->page('/products/TF-0500')->assertNotFound();
        Livewire::test(ProductReview::class, ['product' => $product->fresh()])->call('reactivate');
        $this->page('/products/TF-0500')->assertOk();

        $rejected = $this->product($merchant, ProductStatus::Pending, 'TF-0501');
        Livewire::test(ProductReview::class, ['product' => $rejected])->call('ask', 'reject')->set('reason', 'الوصف ناقص')->call('reject');
        $this->assertSame(ProductStatus::Rejected, $rejected->fresh()->status);
        Livewire::test(ProductReview::class, ['product' => $rejected->fresh()])->call('approve')->assertHasErrors('state');
        $this->assertSame(ProductStatus::Rejected, $rejected->fresh()->status);
    }

    public function test_waiting_edit_is_approved_or_rejected(): void
    {
        $merchant = $this->merchant(MerchantStatus::Approved);
        $product = $this->product($merchant, ProductStatus::Approved, 'TF-0500', '149.000');
        $product->forceFill(['commission_type' => CommissionType::Percent, 'commission_value' => '10.000'])->save();
        Storage::disk('public')->put('products/'.$product->id.'/new.jpg', 'x');

        $data = ProductData::from($product);
        $data['name'] = 'إبريق شاي كبير';
        $data['variants'][0]['price'] = '139.000';
        $data['variants'][] = ['id' => null, 'sku' => 'TF-0502', 'values' => [], 'price' => '20.000', 'compare_at_price' => null, 'qty' => 1];
        $data['images'][] = ['id' => null, 'path' => 'products/'.$product->id.'/new.jpg'];
        $revision = $product->revisions()->create(['data' => $data]);
        $this->signIn();

        $this->get('/admin/products/'.$product->id.'/edit')->assertRedirect('/admin/products/'.$product->id.'/revision');
        $this->get('/admin/products/'.$product->id.'/revision')->assertOk()
            ->assertSee('149.00')->assertSee('139.00')->assertSee('إبريق شاي كبير');

        // Rejected: the approved version stays and the new image file goes.
        Livewire::test(RevisionReview::class, ['product' => $product])->call('ask', 'reject')->set('reason', 'السعر غير صحيح')->call('reject')
            ->assertRedirect('/admin/products/'.$product->id);
        $this->assertSame(ReviewStatus::Rejected, $revision->fresh()->status);
        $this->assertSame('149.000', $product->variants()->first()->price);
        Storage::disk('public')->assertMissing('products/'.$product->id.'/new.jpg');

        $data['images'] = ProductData::from($product)['images'];
        $data['variants'] = [ProductData::from($product)['variants'][0]];
        $data['variants'][0]['price'] = '139.000';
        $product->revisions()->create(['data' => $data]);

        Livewire::test(RevisionReview::class, ['product' => $product])
            ->assertSet('commission_value', '10')
            ->call('approve')->assertRedirect('/admin/products/'.$product->id);
        $product->refresh();
        $this->assertSame('إبريق شاي كبير', $product->name);
        $this->assertSame('139.000', $product->variants()->first()->price);
        $this->page('/products/TF-0500')->assertSee('139.00');
        $changes = AdminLog::where('action', 'revision.approve')->sole()->changes;
        $this->assertSame(['149.00', '139.00'], $changes['السعر (TF-0500)']);
        $this->assertSame(['إبريق شاي', 'إبريق شاي كبير'], $changes['الاسم']);
        Livewire::test(RevisionReview::class, ['product' => $product])->assertSee('لا يوجد تعديل قيد المراجعة');
    }

    public function test_owner_product_with_images_and_variants_goes_live(): void
    {
        $this->signIn();
        $category = Category::first();

        $form = Livewire::test(ProductForm::class)
            ->set('name', 'كاسات زجاج')->set('description', 'طقم كاسات')->set('weight', '1.2')->set('category_id', (string) $category->id)
            ->call('save')->assertHasErrors(['images']);

        $form->set('newPhotos', [$this->jpg('one.jpg'), $this->jpg('two.jpg')])
            ->assertCount('images', 2)
            ->call('moveImage', 1, -1)
            ->set('has_variants', true)
            ->set('options.0.name', 'اللون')->set('options.0.values', 'أحمر، أزرق')
            ->call('addOption')->set('options.1.name', 'المقاس')->set('options.1.values', 'صغير, كبير')
            ->assertCount('variants', 4);

        foreach (range(0, 3) as $i) {
            $form->set("variants.$i.price", '25')->set("variants.$i.qty", '3');
        }
        $form->set('variants.0.compare_at_price', '20')->call('save')->assertHasErrors(['variants.0.compare_at_price']);
        $form->set('variants.0.compare_at_price', '30')->set('variants.1.sku', 'TF-001')->call('save')->assertHasErrors(['variants.1.sku']);
        $form->set('variants.1.sku', 'TF-0777')->call('save')->assertHasNoErrors()->assertRedirect('/admin/store/products');

        $product = Product::where('name', 'كاسات زجاج')->sole();
        $this->assertTrue($product->merchant->is_owner);
        $this->assertSame(ProductStatus::Approved, $product->status);
        $this->assertNull($product->commission_type);
        $this->assertSame(4, $product->variants()->count());
        $this->assertSame(['أحمر / صغير', 'أحمر / كبير', 'أزرق / صغير', 'أزرق / كبير'], $product->variants->map->label()->all());
        $this->assertSame('30.000', $product->variants->first()->compare_at_price);
        $paths = $product->images()->pluck('path');
        $this->assertCount(2, $paths);
        Storage::disk('public')->assertExists($paths->all());
        $this->assertSame('store_product.create', AdminLog::sole()->action);

        $sku = $product->variants->first()->sku;
        $this->page('/products/'.$sku)->assertOk()->assertSee(Storage::disk('public')->url($paths[0]), false)->assertSee('25.00');

        // Edit: drop one image and one value; the removed variant is soft deleted.
        Livewire::test(ProductForm::class, ['product' => $product])
            ->call('removeImage', 1)
            ->set('options.1.values', 'صغير')
            ->assertCount('variants', 2)
            ->call('save')->assertHasNoErrors();
        $this->assertSame(2, $product->variants()->count());
        $this->assertSame(4, $product->variants()->withTrashed()->count());
        Storage::disk('public')->assertMissing($paths[1]);
        $this->assertArrayHasKey('الصور', AdminLog::where('action', 'store_product.update')->sole()->changes);

        Livewire::test(ProductList::class, ['store' => true])->assertSee('كاسات زجاج')->call('delete', $product->id);
        $this->assertSoftDeleted($product);
        $this->page('/products/'.$sku)->assertNotFound();
    }

    public function test_admin_edit_of_merchant_product_applies_at_once(): void
    {
        $merchant = $this->merchant(MerchantStatus::Approved);
        $product = $this->product($merchant, ProductStatus::Approved);
        $product->forceFill(['commission_type' => CommissionType::Percent, 'commission_value' => '10.000'])->save();
        $this->signIn();

        $this->get('/admin/products/'.$product->id.'/edit')->assertOk()->assertSee('يُطبّق تعديلك فوراً');
        Livewire::test(ProductForm::class, ['product' => $product])
            ->assertSet('merchantProduct', true)->assertSet('commission_value', '10')
            ->set('variants.0.price', '45')->set('commission_value', '8')
            ->call('save')->assertHasNoErrors()->assertRedirect('/admin/products/'.$product->id);

        $this->assertSame('45.000', $product->variants()->first()->price);
        $this->assertSame('8.000', $product->fresh()->commission_value);
        $this->assertSame(ProductStatus::Approved, $product->fresh()->status);
        $changes = AdminLog::where('action', 'product.update')->sole()->changes;
        $this->assertSame(['50.00', '45.00'], $changes['السعر (TF-0500)']);
        $this->assertSame(['10%', '8%'], $changes['العمولة']);

        // With a waiting edit from the merchant the save is refused.
        $component = Livewire::test(ProductForm::class, ['product' => $product]);
        $product->revisions()->create(['data' => ProductData::from($product)]);
        $component->set('variants.0.price', '40')->call('save')->assertHasErrors('state');
        $this->assertSame('45.000', $product->variants()->first()->price);
    }

    public function test_categories(): void
    {
        $this->signIn();
        Livewire::test(Categories::class)
            ->set('name', 'إضاءة')->set('slug', 'Cooking Tools')->call('save')->assertHasErrors('slug')
            ->set('slug', Category::first()->slug)->call('save')->assertHasErrors('slug')
            ->set('slug', 'lighting')->set('art', 'jar')->call('save')->assertHasNoErrors();

        $new = Category::where('slug', 'lighting')->sole();
        $this->page('/c/lighting')->assertOk();
        $this->assertSame('category.create', AdminLog::sole()->action);

        $used = Category::first();
        Livewire::test(Categories::class)->call('delete', $used->id)->assertHasErrors('delete')->assertSee('إلى تصنيف آخر أولاً');
        $this->assertNotSoftDeleted($used);

        Livewire::test(Categories::class)->call('edit', $new->id)->set('name', 'الإضاءة')->call('save');
        $this->assertSame(['إضاءة', 'الإضاءة'], AdminLog::where('action', 'category.update')->sole()->changes['الاسم']);
        Livewire::test(Categories::class)->call('delete', $new->id)->assertHasNoErrors();
        $this->assertSoftDeleted($new);
    }

    public function test_settings_change_currency_and_owner_store(): void
    {
        $this->signIn();
        $this->page('/products/TF-001')->assertSee('149.00</span> <small class="cur">ج.م</small>', false);

        Livewire::test(Settings::class)
            ->assertSet('currency', 'EGP')->assertSet('tax_rate', '14.00')->assertSet('shipping_fee_to', 'merchant')
            ->set('tax_enabled', true)->call('save')->assertHasErrors('vat_number')
            ->set('vat_number', '300000000000003')->call('save')->assertHasErrors('vat_number')
            ->set('vat_number', '123456789')->set('currency', 'KWD')->set('tax_rate', '5')
            ->set('commission_type', 'percent')->set('commission_value', '7')
            ->set('shipping_fee_to', 'store')->set('shipping_carrier', 'بوسطة')->set('contact_email', 'Help@Example.test')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('KWD', Setting::read('currency'));
        $this->assertSame('5.00', Setting::read('tax_rate'));
        $this->assertSame('7.000', Setting::read('default_commission_value'));
        $this->assertSame(['store', 'بوسطة', 'help@example.test'], [Setting::read('shipping_fee_to'), Setting::read('shipping_carrier'), Setting::read('contact_email')]);
        $owner = Merchant::where('is_owner', true)->sole();
        $this->assertTrue($owner->tax_enabled);
        // Prices now show with the 5% tax (D-130): 149.000 + 7.450.
        $this->page('/products/TF-001')->assertSee('156.450</span> <small class="cur">د.ك</small>', false);
        $log = AdminLog::where('action', 'settings.update')->sole()->changes;
        $this->assertSame(['EGP', 'KWD'], $log['العملة']);
        $this->assertSame(['للتاجر', 'للمتجر'], $log[__('admin.settings.shipping_fee_to')]);

        // A governorate price with a third decimal blocks a two-decimal currency (D-110).
        $cairo = Governorate::query()->where('name', 'القاهرة')->sole();
        Livewire::test(Shipping::class)->call('edit', $cairo->id)->set('shipping_fee', '1.255')->call('save')->assertHasNoErrors();
        Livewire::test(Settings::class)->set('currency', 'EGP')->call('save')->assertHasErrors('currency');
        $this->assertSame('KWD', Setting::read('currency'));
        Livewire::test(Shipping::class)->call('edit', $cairo->id)->set('shipping_fee', '1.25')->call('save')->assertHasNoErrors();
        Livewire::test(Settings::class)->set('currency', 'EGP')->call('save')->assertHasNoErrors();
        $this->assertSame('EGP', Setting::read('currency'));
    }

    public function test_shipping_page_sets_each_governorate(): void
    {
        $this->signIn();
        $this->page('/admin/shipping')->assertSee('القاهرة')->assertSee('الأقصر')->assertSee('مغلقة');
        $luxor = Governorate::query()->where('name', 'الأقصر')->sole();

        Livewire::test(Shipping::class)->call('edit', $luxor->id)->set('shipping_fee', 'abc')->call('save')->assertHasErrors('shipping_fee')
            ->set('shipping_fee', '85')->set('delivery_days', '3 لـ 5 أيام')->set('is_active', true)->call('save')->assertHasNoErrors()->assertSet('editing', null);

        $luxor->refresh();
        $this->assertSame(['85.000', '3 لـ 5 أيام', true], [$luxor->shipping_fee, $luxor->delivery_days, $luxor->is_active]);
        $log = AdminLog::where('action', 'shipping.update')->sole();
        $this->assertSame('الأقصر', $log->reason);
        $this->assertSame(['0.00', '85.00'], $log->changes[__('admin.shipping.fee')]);
        // Now offered at checkout.
        $this->assertTrue(Governorate::forCheckout()->contains('name', 'الأقصر'));
    }

    public function test_lists_filter_and_log_rows_are_kept(): void
    {
        $merchant = $this->merchant(MerchantStatus::Approved);
        $this->product($merchant);
        $approved = $this->product($merchant, ProductStatus::Approved, 'TF-0600');
        $approved->revisions()->create(['data' => ProductData::from($approved)]);
        $this->signIn();

        Livewire::test(ProductList::class)->assertSee('إبريق شاي')->assertSee('(1)', false)
            ->set('tab', 'edits')->assertSee('/admin/products/'.$approved->id.'/revision')
            ->set('q', 'TF-0600')->assertSee('إبريق شاي')
            ->set('q', 'لا يوجد')->assertSee('لا توجد عناصر');
        Livewire::test(ProductList::class, ['store' => true])->assertSee('مقلاة')->assertDontSee('إبريق شاي');
        $this->get('/admin/merchants?status=approved')->assertSee('متجر الأواني');
        $this->get('/admin/customers')->assertOk();

        Livewire::test(MerchantShow::class, ['merchant' => $merchant])->call('ask', 'suspend')->set('reason', 'تجربة الإيقاف')->call('suspend');
        $row = AdminLog::sole();
        $this->expectException(LogicException::class);
        $row->delete();
    }

    public function test_money_follows_the_currency_decimals(): void
    {
        $this->assertSame(14950, Money::toMinor('149.5'));
        $this->assertSame('149.50', Money::fromStored('149.500'));
        $this->assertSame('139.500', Money::toStored('139.5'));
        $this->assertTrue(Money::fits('1.200', 2));
        $this->assertTrue(Money::fits('1.250', 2));
        $this->assertFalse(Money::fits('1.255', 2));

        Setting::write('currency', 'KWD');
        $this->assertSame(12500, Money::toMinor('12.5'));
        $this->assertSame('12.500', Money::format(12500));
        $this->assertSame('12.125', Money::fromStored('12.125'));
    }
}
