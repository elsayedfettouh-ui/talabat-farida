<?php

namespace Tests\Feature;

use App\Admin\Commission;
use App\Admin\ProductData;
use App\Admin\ProductReview;
use App\Admin\StaleState;
use App\Auth\EmailCodes;
use App\Enums\CommissionType;
use App\Enums\DocumentType;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Livewire\Admin\MerchantShow;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\Settings;
use App\Livewire\Merchant\Account;
use App\Livewire\Merchant\ProductList;
use App\Livewire\Merchant\ProductShow;
use App\Livewire\Merchant\StaffForm;
use App\Livewire\Merchant\StaffList;
use App\Livewire\Merchant\StoreChangesForm;
use App\Livewire\Merchant\StoreData;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** The merchant panel (docs/13-merchant.md). */
class MerchantPanelTest extends TestCase
{
    private Merchant $merchant;

    private MerchantUser $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        Storage::fake('public');
        Storage::fake('local');
        [$this->merchant, $this->owner] = $this->merchant('01051234567');
    }

    protected function tearDown(): void
    {
        EmailCodes::generateUsing(fn () => '1234');
        parent::tearDown();
    }

    /** @return array{0: Merchant, 1: MerchantUser} */
    private function merchant(string $phone, MerchantStatus $status = MerchantStatus::Approved): array
    {
        $merchant = new Merchant([
            'trade_name' => 'متجر '.$phone, 'contact_name' => 'سارة', 'phone' => $phone, 'email' => $phone.'@example.test',
            'cr_number' => '1010123456', 'iban' => 'EG380019000500000000263180002', 'city' => 'القاهرة',
        ]);
        $merchant->forceFill(['status' => $status])->save();
        $owner = $merchant->users()->create(['name' => 'سارة', 'email' => $phone.'@example.test', 'phone' => $phone, 'password' => 'secret123']);
        $owner->forceFill(['is_primary' => true])->save();

        return [$merchant, $owner];
    }

    private function staff(array $permissions, string $phone = '01059999999'): MerchantUser
    {
        $staff = $this->merchant->users()->create([
            'name' => 'فهد', 'email' => $phone.'@example.test', 'phone' => $phone, 'password' => 'first123', 'permissions' => $permissions,
        ]);
        $staff->forceFill(['is_primary' => false])->save();

        return $staff;
    }

    private function product(Merchant $merchant, ProductStatus $status = ProductStatus::Approved, string $sku = 'TF-0700', string $price = '149.000'): Product
    {
        $product = new Product(['category_id' => Category::first()->id, 'name' => 'قدر طبخ 24 سم', 'description' => 'قدر للتجربة', 'weight' => '1.500']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => $status, 'commission_type' => CommissionType::Percent, 'commission_value' => '10.000'])->save();
        $product->variants()->create(['sku' => $sku, 'price' => $price, 'qty' => 5]);
        $product->images()->create(['path' => 'demo/art/pot.svg', 'position' => 0]);

        return $product;
    }

    /** A fresh session for the user, as a new browser would have (auth.session checks the stored password hash). */
    private function signIn(MerchantUser $user): void
    {
        $this->flushSession();
        $this->actingAs($user, 'merchant');
    }

    private function admin(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    /** A store page read fresh, as a new request would (the catalog is per request). */
    private function page(string $url)
    {
        $this->app->forgetScopedInstances();

        return $this->followingRedirects()->get($url);
    }

    private function pdf(string $name = 'doc.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    public function test_pages_follow_the_account_and_its_permissions(): void
    {
        $this->get('/merchant/products')->assertRedirect('/login');

        $this->signIn($this->owner);
        foreach (['/merchant', '/merchant/products', '/merchant/products/create', '/merchant/store', '/merchant/store/changes', '/merchant/staff', '/merchant/staff/create', '/merchant/account'] as $url) {
            $this->get($url)->assertOk();
        }

        // Another merchant's product or staff account is not found (part 2).
        [$other, $otherOwner] = $this->merchant('01057777777');
        $theirs = $this->product($other);
        $theirStaff = $other->users()->create(['name' => 'س', 'email' => 's@example.test', 'phone' => '01056666666', 'password' => 'first123']);
        $this->get('/merchant/products/'.$theirs->id)->assertNotFound();
        $this->get('/merchant/products/'.$theirs->id.'/edit')->assertNotFound();
        $this->get('/merchant/staff/'.$theirStaff->id.'/edit')->assertNotFound();
        $this->get('/merchant/staff/'.$this->owner->id.'/edit')->assertNotFound();

        // Staff with products only: no store data, no staff screen, and no menu link to them.
        $staff = $this->staff(['products']);
        $this->signIn($staff);
        $this->get('/merchant/products')->assertOk();
        $this->get('/merchant/store')->assertForbidden();
        $this->get('/merchant/staff')->assertForbidden();
        $this->get('/merchant')->assertOk()->assertSee('منتجاتي')->assertDontSee('بيانات المتجر')->assertDontSee('href="'.url('/merchant/staff').'"', false);

        // A merchant that is not approved goes to its status page.
        $this->merchant->forceFill(['status' => MerchantStatus::Suspended])->save();
        $this->signIn($this->owner->fresh());
        $this->get('/merchant/products')->assertRedirect('/merchant/status');
    }

    public function test_a_new_product_waits_for_review(): void
    {
        $this->signIn($this->owner);
        $form = Livewire::test(ProductForm::class, ['forMerchant' => true])
            ->assertSet('forMerchant', true)->assertSet('merchantProduct', false)
            ->set('name', 'صحن تقديم')->set('description', 'صحن للتجربة')->set('weight', '0.8')->set('category_id', (string) Category::first()->id)
            ->set('newPhotos', [UploadedFile::fake()->image('a.jpg', 300, 300)])
            ->set('variants.0.price', '30');
        $sku = $form->get('variants.0.sku');
        $form->call('save')->assertHasNoErrors();

        $product = Product::where('name', 'صحن تقديم')->sole();
        $form->assertRedirect('/merchant/products/'.$product->id);
        $this->assertSame($this->merchant->id, $product->merchant_id);
        $this->assertSame(ProductStatus::Pending, $product->status);
        $this->assertNull($product->commission_type);
        Storage::disk('public')->assertExists($product->images()->first()->path);
        $this->page('/products/'.$sku)->assertNotFound();

        $this->admin();
        ProductReview::approve($product, Commission::fromInput('percent', '10'));
        $this->page('/products/'.$sku)->assertOk()->assertSee('صحن تقديم');
    }

    public function test_a_wrong_photo_is_refused_and_does_not_block_the_next(): void
    {
        // BUG-005 (docs/10-testing.md): the message was "validation.image", and the bad file stayed and failed every later pick.
        $this->signIn($this->owner);
        $form = Livewire::test(ProductForm::class, ['forMerchant' => true])
            ->set('newPhotos', [UploadedFile::fake()->create('photo.pdf', 10, 'application/pdf')])
            ->assertHasErrors('newPhotos.0')->assertSee('يجب أن تكون الصورة JPG أو PNG أو WebP.')->assertDontSee('validation.')
            ->assertSet('newPhotos', []);

        $form->set('newPhotos', [UploadedFile::fake()->image('a.png', 300, 300)])->assertHasNoErrors();
        $this->assertCount(1, $form->get('images'));
    }

    public function test_a_rejected_product_is_fixed_and_sent_again(): void
    {
        $product = $this->product($this->merchant, ProductStatus::Rejected);
        $product->forceFill(['rejection_reason' => 'الصور غير واضحة'])->save();
        $this->signIn($this->owner);

        Livewire::test(ProductShow::class, ['product' => $product])->assertSee('الصور غير واضحة')->assertSee('عدّل وأرسل مرة أخرى');
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])
            ->set('description', 'وصف أوضح')->call('save')->assertHasNoErrors();

        $product->refresh();
        $this->assertSame(ProductStatus::Pending, $product->status);
        $this->assertNull($product->rejection_reason);
        $this->assertSame('وصف أوضح', $product->description);
    }

    public function test_an_approved_product_changes_only_after_review(): void
    {
        $product = $this->product($this->merchant);
        $this->signIn($this->owner);
        $this->page('/products/TF-0700')->assertSee('149.00');

        // Same as the approved version: nothing is sent.
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])->call('save')->assertHasErrors('state');
        $this->assertSame(0, $product->revisions()->count());

        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])
            ->set('variants.0.price', '139')->call('save')->assertHasNoErrors()->assertRedirect('/merchant/products/'.$product->id);
        $revision = $product->pendingRevision()->sole();
        $this->assertSame('139.000', $revision->data['variants'][0]['price']);
        $this->assertSame($this->owner->id, $revision->merchant_user_id);
        $this->assertSame('149.000', $product->variants()->first()->price);
        $this->page('/products/TF-0700')->assertSee('149.00')->assertDontSee('139.00');

        // The form opens on the waiting edit; a second edit replaces it.
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])
            ->assertSet('variants.0.price', '139.00')->set('variants.0.qty', '20')->call('save')->assertHasNoErrors();
        $this->assertSame(1, $product->revisions()->count());
        $this->assertSame(20, $product->pendingRevision()->sole()->data['variants'][0]['qty']);

        // Withdraw: the edit is gone, the approved version stays.
        Livewire::test(ProductShow::class, ['product' => $product])->assertSee('عليه تعديل قيد المراجعة')->call('withdraw')->assertHasNoErrors();
        $this->assertSame(0, $product->revisions()->count());

        // Sent again and approved: the store price changes, the home page tells the merchant.
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])->set('variants.0.price', '139')->call('save');
        $admin = $this->admin();
        ProductReview::approveRevision($product->pendingRevision()->sole(), Commission::fromInput('percent', '10'));
        $this->assertSame('139.000', $product->variants()->first()->price);
        $this->page('/products/TF-0700')->assertSee('139.00');

        Auth::guard('admin')->logout();
        $this->signIn($this->owner);
        $this->get('/merchant')->assertOk()->assertSee('قُبل تعديلك على «قدر طبخ 24 سم»')->assertDontSee($admin->name);
    }

    public function test_a_suspended_product_is_not_edited_but_can_be_deleted(): void
    {
        $product = $this->product($this->merchant, ProductStatus::Suspended);
        $product->forceFill(['rejection_reason' => 'شكوى من مشتري'])->save();
        $this->signIn($this->owner);

        $this->get('/merchant/products/'.$product->id.'/edit')->assertRedirect('/merchant/products/'.$product->id);
        $this->get('/merchant/products/'.$product->id)->assertOk()->assertSee('شكوى من مشتري');
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])
            ->set('variants.0.price', '100')->call('save')->assertHasErrors('state');

        Livewire::test(ProductShow::class, ['product' => $product])->call('delete')->assertRedirect('/merchant/products');
        $this->assertSoftDeleted($product);
    }

    public function test_deleting_an_approved_product_hides_it_and_drops_its_edit(): void
    {
        $product = $this->product($this->merchant);
        $data = ProductData::from($product);
        $data['images'][] = ['id' => null, 'path' => 'products/'.$product->id.'/new.jpg'];
        Storage::disk('public')->put('products/'.$product->id.'/new.jpg', 'x');
        $product->revisions()->create(['data' => $data]);
        $this->signIn($this->owner);

        Livewire::test(ProductShow::class, ['product' => $product])->call('delete');
        $this->assertSoftDeleted($product);
        $this->assertSame(0, $product->revisions()->count());
        Storage::disk('public')->assertMissing('products/'.$product->id.'/new.jpg');
        $this->page('/products/TF-0700')->assertNotFound();
    }

    public function test_a_sku_in_a_waiting_edit_is_taken(): void
    {
        [$other] = $this->merchant('01057777777');
        $theirs = $this->product($other, ProductStatus::Approved, 'TF-0800');
        $data = ProductData::from($theirs);
        $data['variants'][0]['sku'] = 'NEW-1';
        $theirs->revisions()->create(['data' => $data]);

        $product = $this->product($this->merchant);
        $this->signIn($this->owner);
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])
            ->set('variants.0.sku', 'NEW-1')->call('save')->assertHasErrors('variants.0.sku');

        // A SKU taken after the edit was sent blocks the approval.
        Livewire::test(ProductForm::class, ['product' => $product, 'forMerchant' => true])
            ->set('variants.0.sku', 'NEW-2')->call('save')->assertHasNoErrors();
        $theirs->variants()->first()->update(['sku' => 'NEW-2']);
        $this->admin();
        $this->expectException(StaleState::class);
        ProductReview::approveRevision($product->pendingRevision()->sole(), Commission::fromInput('percent', '10'));
    }

    public function test_store_data_changes_at_once_or_by_request(): void
    {
        $this->merchant->documents()->create(['type' => DocumentType::Iban, 'path' => 'merchant-documents/1/old.pdf', 'original_name' => 'old.pdf', 'size' => 10]);
        Storage::disk('local')->put('merchant-documents/1/old.pdf', '%PDF');
        $this->signIn($this->owner);

        Livewire::test(StoreData::class)->set('city', 'جدة')->call('save')->assertHasErrors('city');
        Livewire::test(StoreData::class)->set('city', 'الجيزة')->call('save')->assertHasNoErrors();
        $this->assertSame('الجيزة', $this->merchant->fresh()->city);

        // Nothing changed: nothing is sent.
        Livewire::test(StoreChangesForm::class)->call('submit')->assertHasErrors('state');

        // Turning tax on needs the number and the certificate.
        Livewire::test(StoreChangesForm::class)->set('tax_enabled', true)->call('submit')->assertHasErrors(['vat_number', 'files.vat']);

        Livewire::test(StoreChangesForm::class)
            ->set('iban', 'eg80 0002 0001 5678 9012 3451 8000 2')->set('files.iban', $this->pdf('iban-new.pdf'))
            ->call('submit')->assertHasNoErrors()->assertRedirect('/merchant/store');
        $request = MerchantChangeRequest::sole();
        $this->assertSame(['iban' => 'EG800002000156789012345180002'], $request->data);
        // Both are encrypted at rest (docs/15-pre-launch.md, part 36).
        $this->assertStringNotContainsString('EG80', DB::table('merchant_change_requests')->value('data'));
        $this->assertStringNotContainsString('EG38', DB::table('merchants')->where('id', $this->merchant->id)->value('iban'));
        $this->assertSame('EG380019000500000000263180002', $this->merchant->fresh()->iban);
        Livewire::test(StoreData::class)->assertSee('EG800002000156789012345180002')->assertSee('iban-new.pdf');

        // The super admin approves: the IBAN and the file change, the old file is deleted, the log keeps both masked (D-482).
        $this->admin();
        Livewire::test(MerchantShow::class, ['merchant' => $this->merchant])->assertSee('طلب تعديل بيانات قيد المراجعة')->call('approveChange')->assertHasNoErrors();
        $this->assertSame('EG800002000156789012345180002', $this->merchant->fresh()->iban);
        $this->assertSame('iban-new.pdf', $this->merchant->documents()->where('type', 'iban')->value('original_name'));
        Storage::disk('local')->assertMissing('merchant-documents/1/old.pdf');
        $this->assertSame(['EG38•••••0002', 'EG80•••••0002'], AdminLog::where('action', 'merchant.change_approve')->sole()->changes['الآيبان']);
        Livewire::test(MerchantShow::class, ['merchant' => $this->merchant->fresh()])->assertSee('EG800002000156789012345180002');
    }

    public function test_a_change_request_is_rejected_or_withdrawn(): void
    {
        $this->signIn($this->owner);
        Livewire::test(StoreChangesForm::class)->set('trade_name', 'اسم جديد')->set('files.cr', $this->pdf('cr.pdf'))->call('submit')->assertHasNoErrors();
        $path = MerchantChangeRequest::sole()->documents[0]['path'];
        Storage::disk('local')->assertExists($path);

        // The merchant replaces it while the admin has the page open: the admin's button is refused.
        $this->admin();
        $page = Livewire::test(MerchantShow::class, ['merchant' => $this->merchant]);
        $this->travel(2)->seconds();
        $this->signIn($this->owner);
        Livewire::test(StoreChangesForm::class)->set('trade_name', 'اسم أحدث')->call('submit')->assertHasNoErrors();
        $page->call('approveChange')->assertHasErrors('state');
        $this->assertSame('متجر 01051234567', $this->merchant->fresh()->trade_name);

        Livewire::test(MerchantShow::class, ['merchant' => $this->merchant])
            ->call('ask', 'rejectChange')->set('reason', 'الاسم ما يطابق السجل')->call('rejectChange')->assertHasNoErrors();
        $this->assertSame(ReviewStatus::Rejected, MerchantChangeRequest::sole()->status);
        Storage::disk('local')->assertMissing($path);
        Livewire::test(StoreData::class)->assertSee('الاسم ما يطابق السجل');

        Livewire::test(StoreChangesForm::class)->set('trade_name', 'اسم ثالث')->call('submit');
        Livewire::test(StoreData::class)->call('withdraw')->assertHasNoErrors();
        $this->assertSame(0, MerchantChangeRequest::where('status', 'pending')->count());
    }

    public function test_the_merchant_manages_its_staff(): void
    {
        $this->signIn($this->owner);
        Livewire::test(StaffForm::class)->set('name', 'فهد')->set('email', 'fahad@example.test')->set('phone', '01059999999')
            ->set('password', 'short')->call('save')->assertHasErrors(['password', 'permissions']);
        Livewire::test(StaffForm::class)->set('name', 'فهد')->set('email', 'fahad@example.test')->set('phone', '01059999999')
            ->set('password', 'first123')->set('permissions', ['products'])->call('save')->assertHasNoErrors()->assertRedirect('/merchant/staff');

        $staff = MerchantUser::where('email', 'fahad@example.test')->sole();
        $this->assertSame($this->merchant->id, $staff->merchant_id);
        $this->assertFalse($staff->is_primary);
        $this->assertTrue($staff->must_change_password);
        $this->assertSame(['products'], $staff->permissions);

        // Staff cannot manage staff, even by calling the button directly.
        $staff->forceFill(['must_change_password' => false])->save();
        $this->signIn($staff);
        Livewire::test(StaffList::class)->assertForbidden();

        // A reset password signs the staff member out of the open session.
        $this->get('/merchant/products')->assertOk();
        $hash = session('password_hash_merchant');
        $this->assertNotNull($hash);
        $this->signIn($this->owner);
        Livewire::test(StaffForm::class, ['staff' => $staff])->set('new_password', 'again123')->call('resetPassword')->assertHasNoErrors();
        $staff->refresh();
        $this->assertTrue($staff->must_change_password);
        $this->flushSession();
        $this->withSession(['password_hash_merchant' => $hash])->actingAs($staff, 'merchant');
        $this->get('/merchant/products')->assertRedirect('/login');

        // Deleted: the account cannot be loaded or used any more.
        $this->signIn($this->owner);
        Livewire::test(StaffList::class)->assertSee('فهد')->call('delete', $staff->id);
        $this->assertSoftDeleted($staff);
        $this->assertNull(Auth::guard('merchant')->getProvider()->retrieveById($staff->id));
    }

    public function test_a_new_email_needs_its_code_and_the_phone_changes_at_once(): void
    {
        EmailCodes::generateUsing(fn () => '4821');
        $this->signIn($this->owner);
        $contact = $this->merchant->fresh()->email;

        // The phone changes at once (docs/14-egypt.md, part 3).
        Livewire::test(Account::class)->set('phone', '01058888888')->call('save')->assertHasNoErrors();
        $this->assertSame('01058888888', $this->owner->fresh()->phone);

        $account = Livewire::test(Account::class)->set('new_email', 'New@Example.test')->call('sendCode')->assertHasNoErrors()->assertSet('pending', 'new@example.test');
        $account->set('code', '1111')->call('confirmEmail')->assertHasErrors('code');
        $this->assertNotSame('new@example.test', $this->owner->fresh()->email);
        // BUG-002 (docs/10-testing.md): after the fifth wrong try only "ask for a new code" shows.
        for ($i = 0; $i < 4; $i++) {
            $account->set('code', '2222')->call('confirmEmail');
        }
        $this->assertSame([__('merchant.code.errors.renew')], $account->errors()->get('code'));
        $this->travel(61)->seconds();
        $account->call('sendCode')->assertHasNoErrors();

        $account->set('code', '4821')->call('confirmEmail')->assertHasNoErrors();
        $this->assertSame('new@example.test', $this->owner->fresh()->email);
        // The store's contact email is separate (D-118).
        $this->assertSame($contact, $this->merchant->fresh()->email);
    }

    public function test_the_list_shows_commission_and_waiting_edits(): void
    {
        $product = $this->product($this->merchant);
        $product->revisions()->create(['data' => ProductData::from($product)]);
        $this->product($this->merchant, ProductStatus::Pending, 'TF-0701');
        [$other] = $this->merchant('01057777777');
        $this->product($other, ProductStatus::Approved, 'TF-0702')->forceFill(['name' => 'منتج تاجر ثاني'])->save();
        $this->signIn($this->owner);

        Livewire::test(ProductList::class)->assertSee('10%')->assertSee('عليه تعديل قيد المراجعة')->assertDontSee('منتج تاجر ثاني')
            ->set('tab', 'edits')->assertSee('قدر طبخ 24 سم');
    }

    public function test_currency_check_counts_waiting_edits(): void
    {
        Setting::write('currency', 'KWD');
        $product = $this->product($this->merchant, ProductStatus::Approved, 'TF-0700', '10.000');
        $data = ProductData::from($product);
        $data['variants'][0]['price'] = '10.255';
        $product->revisions()->create(['data' => $data]);

        $this->admin();
        Livewire::test(Settings::class)->set('currency', 'SAR')->call('save')->assertHasErrors('currency');
    }
}
