<?php

namespace Tests\Feature;

use App\Admin\OwnerStore;
use App\Enums\AdminPermission;
use App\Enums\CommissionType;
use App\Enums\ProductStatus;
use App\Livewire\Admin\Coupons;
use App\Livewire\Admin\EraseCustomer;
use App\Livewire\Admin\Import;
use App\Livewire\Admin\LogList;
use App\Livewire\Admin\LowStock;
use App\Livewire\Admin\OrderShow;
use App\Livewire\Admin\Password;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\ProductList;
use App\Livewire\Admin\ProductReview;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\StaffForm;
use App\Livewire\Admin\StaffList;
use App\Livewire\Admin\StockCard;
use App\Livewire\Admin\TwoFactorChallenge;
use App\Livewire\Admin\TwoFactorSetup;
use App\Livewire\Login;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Notifications\Inbox;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Staff accounts of the super admin panel and their permissions (docs/08-admin.md, part 6.1, D-509). */
class AdminStaffTest extends TestCase
{
    use MakesOrders;

    /** null: every account; "redirect": sends an account that is ready on; "variant": by whose product it is. */
    private const PAGES = [
        'admin.home' => null,
        'admin.password' => 'redirect',
        'admin.notifications' => null,
        'admin.notifications.open' => 'redirect',
        'admin.orders' => 'orders',
        'admin.orders.show' => 'orders',
        'admin.orders.print' => 'orders',
        'admin.returns' => 'orders',
        'admin.requests' => 'orders',
        'admin.requests.show' => 'orders',
        'admin.requests.photo' => 'orders',
        'admin.reports' => 'money',
        'admin.reports.export' => 'money',
        'admin.payouts' => 'money',
        'admin.payouts.show' => 'money',
        'admin.payouts.export' => 'money',
        // The item card of a merchant's product; the store's own is in its own test below.
        'admin.stock' => 'review',
        'admin.stock.export' => 'review',
        'admin.store.products' => 'store',
        'admin.store.products.create' => 'store',
        'admin.store.products.edit' => 'store',
        'admin.categories' => 'store',
        'admin.low-stock' => 'store',
        'admin.low-stock.export' => 'store',
        'admin.import' => 'store',
        'admin.import.download' => 'store',
        'admin.merchants' => 'review',
        'admin.merchants.show' => 'review',
        'admin.merchants.document' => 'review',
        'admin.merchants.change-document' => 'review',
        'admin.products' => 'review',
        'admin.products.show' => 'review',
        'admin.products.revision' => 'review',
        'admin.products.edit' => 'review',
        'admin.stock-requests' => 'review',
        'admin.ratings' => 'review',
        'admin.customers' => 'customers',
        'admin.customers.show' => 'customers',
        'admin.stock-alerts' => 'customers',
        'admin.shipping' => 'shop',
        'admin.coupons' => 'shop',
        'admin.content' => 'shop',
        'admin.content.edit' => 'shop',
        'admin.content.preview' => 'shop',
        'admin.staff' => 'primary',
        'admin.staff.create' => 'primary',
        'admin.staff.edit' => 'primary',
        'admin.settings' => 'primary',
        'admin.logs' => 'primary',
        'admin.trash' => 'primary',
    ];

    private function boss(): Admin
    {
        return Admin::query()->firstWhere('email', 'boss@example.test')
            ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
    }

    /** @param  list<string>  $permissions */
    private function staff(array $permissions, string $email = 'staff@example.test'): Admin
    {
        $staff = Admin::create(['name' => 'محمود', 'email' => $email, 'password' => 'secret123', 'permissions' => $permissions]);

        return $staff->fresh();
    }

    private function signIn(Admin $admin): static
    {
        // Another account in the same session would be signed out by auth.session.
        $this->flushSession();

        return $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    /** @return iterable<string, array{string}> */
    public static function accounts(): iterable
    {
        foreach (['primary', 'none', ...array_column(AdminPermission::cases(), 'value')] as $account) {
            yield $account => [$account];
        }
    }

    public function test_the_list_covers_every_admin_page(): void
    {
        $panel = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => in_array('auth:admin', $r->gatherMiddleware(), true) && in_array('GET', $r->methods(), true))
            ->map(fn (Route $r) => $r->getName())->sort()->values()->all();
        $listed = array_keys(self::PAGES);
        sort($listed);

        $this->assertSame($listed, $panel);
    }

    #[DataProvider('accounts')]
    public function test_every_page_with_one_permission(string $account): void
    {
        $merchant = $this->taxedMerchant();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $product = $merchant->products()->sole();
        $own = OwnerStore::get()->products()->firstOrFail();
        $customer = Customer::query()->forceCreate(['phone' => '01051234567', 'name' => 'نورة']);
        $change = $merchant->changeRequests()->create(['data' => ['trade_name' => 'اسم آخر']]);
        $other = $this->staff(['orders'], 'other@example.test');
        $request = SpecialRequest::query()->create(['number' => 9001, 'name' => 'نورة', 'phone' => '01051234567', 'city' => 'القاهرة', 'item' => 'ماكينة قهوة']);
        $user = $account === 'primary' ? $this->boss() : $this->staff($account === 'none' ? [] : [$account]);
        $this->signIn($user);

        foreach (self::PAGES as $page => $needs) {
            $params = match ($page) {
                'admin.orders.show', 'admin.orders.print' => ['order' => $order->number],
                'admin.requests.show', 'admin.requests.photo' => ['request' => $request->number],
                'admin.payouts.show', 'admin.payouts.export', 'admin.merchants.show' => ['merchant' => $merchant->id],
                'admin.merchants.document' => ['merchant' => $merchant->id, 'type' => 'iban'],
                'admin.merchants.change-document' => ['merchant' => $merchant->id, 'change' => $change->id, 'type' => 'iban'],
                'admin.stock', 'admin.stock.export' => ['variant' => $product->variants()->first()->id],
                'admin.products.show', 'admin.products.revision', 'admin.products.edit' => ['product' => $product->id],
                'admin.store.products.edit' => ['product' => $own->id],
                'admin.customers.show' => ['customer' => $customer->id],
                'admin.content.edit', 'admin.content.preview' => ['key' => 'about'],
                'admin.import.download' => ['type' => 'products'],
                'admin.staff.edit' => ['staff' => $other->id],
                'admin.notifications.open' => ['id' => DatabaseNotification::query()->forceCreate([
                    'id' => (string) Str::uuid7(), 'type' => Inbox::TYPE, 'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                    'permission' => $account === 'primary' ? null : $account, 'data' => ['key' => 'notifications.title', 'params' => [], 'url' => '/admin'],
                ])->id],
                default => [],
            };
            $allowed = $needs === null || $account === 'primary' || $account === $needs;
            $status = $this->get(route($page, $params))->getStatusCode();

            if ($account === 'none' && $page === 'admin.notifications.open') {
                $this->assertSame(404, $status, $page);
            } elseif ($needs === 'redirect') {
                $this->assertSame(302, $status, $page);
            } elseif (! $allowed) {
                $this->assertSame(403, $status, $page.' as '.$account);
            } else {
                // The files and drafts asked for here do not exist, so these answer without a page, not 403.
                $this->assertContains($status, in_array($page, ['admin.merchants.document', 'admin.merchants.change-document', 'admin.requests.photo', 'admin.content.preview'], true) ? [200, 302, 404] : [200], $page.' as '.$account);
            }
        }
    }

    /** The pages guard the address; this keeps the buttons guarded too, in every component added later. */
    public function test_every_admin_component_checks_a_permission(): void
    {
        $open = [Password::class, TwoFactorSetup::class, TwoFactorChallenge::class];
        $byProduct = [ProductForm::class, ProductList::class, StockCard::class];
        $values = ['primary', ...array_column(AdminPermission::cases(), 'value')];
        foreach (File::files(app_path('Livewire/Admin')) as $file) {
            $class = 'App\\Livewire\\Admin\\'.$file->getBasename('.php');
            if (in_array($class, $open, true)) {
                continue;
            }
            if (in_array($class, $byProduct, true)) {
                $this->assertTrue(method_exists($class, 'booted'), $class);

                continue;
            }
            $this->assertTrue(method_exists($class, 'bootAdminScreen'), $class);
            $this->assertContains($class::NEEDS, $values, $class);
        }
    }

    public function test_the_super_admin_adds_a_staff_account_and_it_signs_in(): void
    {
        $this->signIn($this->boss());
        Livewire::test(StaffForm::class)
            ->set('name', 'سارة')->set('email', ' Sara@Example.test ')->set('password', 'first123')
            ->call('save')->assertHasErrors('permissions')
            ->set('permissions', ['orders', 'boss'])->call('save')->assertHasErrors('permissions.1')
            ->set('permissions', ['money', 'orders'])->set('password', 'short')->call('save')->assertHasErrors('password')
            ->set('password', 'first123')->call('save')->assertHasNoErrors()->assertRedirect(route('admin.staff'));

        $staff = Admin::query()->firstWhere('email', 'sara@example.test');
        $this->assertFalse($staff->is_primary);
        $this->assertTrue($staff->must_change_password);
        $this->assertSame(['orders', 'money'], $staff->permissions);
        $this->assertStringNotContainsString('first123', json_encode(AdminLog::query()->get()->toArray()));
        $this->assertSame('staff.create', AdminLog::query()->latest('id')->value('action'));
        $this->get('/admin/staff')->assertOk()->assertSee('سارة')->assertSee('الطلبات، المالية');
        $this->get('/admin/logs')->assertOk()->assertSee('إضافة موظف');

        // The staff member: password, second step, then the first password must go.
        Auth::guard('admin')->logout();
        $this->flushSession();
        Livewire::test(Login::class)->call('show', 'email')->set('email', 'sara@example.test')->set('password', 'first123')
            ->call('loginWithPassword')->assertRedirect(route('admin.two-factor.setup'));
        $this->get('/admin/two-factor/setup')->assertOk();
        Livewire::test(TwoFactorSetup::class)->set('code', app(Google2FA::class)->getCurrentOtp(session('admin.setup_secret')))
            ->call('confirm')->assertSee('الرموز الاحتياطية');
        $this->get('/admin')->assertRedirect(route('admin.password'));
        $this->get('/admin/orders')->assertRedirect(route('admin.password'));
        $this->get('/admin/password')->assertOk()->assertSee(__('panel.merchant.password_forced'));
        Livewire::test(Password::class)->set('password', 'mine12345')->set('password_confirmation', 'mine12345')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.home'));

        $this->assertTrue(Hash::check('mine12345', $staff->fresh()->password));
        $menu = $this->get('/admin')->assertOk()->getContent();
        foreach (['admin.orders' => true, 'admin.returns' => true, 'admin.reports' => true, 'admin.payouts' => true, 'admin.merchants' => false, 'admin.categories' => false,
            'admin.customers' => false, 'admin.shipping' => false, 'admin.settings' => false, 'admin.staff' => false, 'admin.logs' => false, 'admin.trash' => false] as $route => $shown) {
            $this->assertSame($shown, str_contains($menu, 'href="'.route($route).'"'), $route);
        }
        $this->get('/admin/password')->assertRedirect(route('admin.home'));
        $this->get('/admin/merchants')->assertForbidden()->assertSee('ليست لديك صلاحية')->assertSee('مراجعة التجار');
        $this->get('/admin/settings')->assertForbidden()->assertSee('هذه الصفحة لصاحب المتجر فقط.');
    }

    public function test_an_email_is_used_once_even_after_the_account_is_deleted(): void
    {
        $this->signIn($this->boss());
        $gone = $this->staff(['orders'], 'gone@example.test');
        Livewire::test(StaffList::class)->call('delete', $gone->id);

        $form = Livewire::test(StaffForm::class)->set('name', 'سارة')->set('password', 'first123')->set('permissions', ['orders']);
        $form->set('email', 'boss@example.test')->call('save')->assertHasErrors('email');
        $form->set('email', 'gone@example.test')->call('save')->assertHasErrors('email')->assertSee('هذا البريد لموظف محذوف');
    }

    public function test_only_the_super_admin_manages_staff_and_never_another_super_admin(): void
    {
        $boss = $this->boss();
        $second = Admin::createPrimary(['name' => 'شريك', 'email' => 'second@example.test', 'password' => 'secret123']);
        $staff = $this->staff(array_column(AdminPermission::cases(), 'value'));

        $this->signIn($staff);
        Livewire::test(StaffForm::class)->assertForbidden();
        Livewire::test(StaffList::class)->assertForbidden();
        Livewire::test(Settings::class)->assertForbidden();
        Livewire::test(LogList::class)->assertForbidden();
        $this->get('/admin/staff/'.$staff->id.'/edit')->assertForbidden();

        $this->signIn($boss);
        $this->get('/admin/staff/'.$second->id.'/edit')->assertNotFound();
        $this->get('/admin/staff')->assertOk()->assertDontSee('second@example.test');
        Livewire::test(StaffList::class)->call('delete', $second->id)->call('delete', $boss->id);
        $this->assertFalse($second->fresh()->trashed());
        $this->assertFalse($boss->fresh()->trashed());
    }

    public function test_a_permission_taken_away_stops_the_open_page_too(): void
    {
        $order = $this->placeOrder(['TF-001' => 1]);
        $staff = $this->staff(['orders', 'shop']);
        $this->signIn($staff);
        $page = Livewire::test(OrderShow::class, ['order' => $order]);
        $coupons = Livewire::test(Coupons::class);

        $this->boss();
        $staff->forceFill(['permissions' => ['shop']])->save();
        $page->call('confirmOrder')->assertForbidden();
        $coupons->call('startNew')->assertOk();
        $this->assertSame('new', $order->merchantOrders()->first()->status->value);
        $this->get('/admin/orders')->assertForbidden();
    }

    public function test_changing_an_account_is_logged_with_old_and_new(): void
    {
        $this->signIn($this->boss());
        $staff = $this->staff(['orders']);
        Livewire::test(StaffForm::class, ['staff' => $staff])
            ->assertSet('permissions', ['orders'])
            ->set('permissions', ['orders', 'store'])->set('email', 'new@example.test')
            ->call('save')->assertHasNoErrors()->assertRedirect(route('admin.staff'));

        $log = AdminLog::query()->latest('id')->first();
        $this->assertSame('staff.update', $log->action);
        $this->assertSame(['الطلبات', 'الطلبات، منتجاتنا'], $log->changes['الصلاحيات']);
        $this->assertSame(['staff@example.test', 'new@example.test'], $log->changes['البريد الإلكتروني']);
        $this->assertArrayNotHasKey('الاسم', $log->changes);
    }

    public function test_a_suspended_account_is_signed_out_and_kept_out_until_reactivated(): void
    {
        $staff = $this->staff(['orders']);
        $this->signIn($staff);
        $open = Livewire::test(OrderShow::class, ['order' => $this->placeOrder(['TF-001' => 1])]);

        $this->signIn($this->boss());
        Livewire::test(StaffForm::class, ['staff' => $staff])->call('suspend')->assertSee('موقوف');
        $this->assertSame('staff.suspend', AdminLog::query()->latest('id')->value('action'));

        $this->signIn($staff->fresh());
        $open->call('confirmOrder')->assertForbidden();
        $this->assertNull(Inbox::user('admin'));
        $this->get('/admin/orders')->assertRedirect(route('login'));
        $this->assertFalse(Auth::guard('admin')->check());

        // The right password says why; a wrong one says nothing about the account.
        $login = fn (string $password) => Livewire::test(Login::class)->call('show', 'email')->set('email', 'staff@example.test')->set('password', $password)->call('loginWithPassword');
        $login('wrong1234')->assertSee('البريد الإلكتروني أو كلمة المرور غير صحيحة.')->assertDontSee('هذا الحساب موقوف');
        $login('secret123')->assertSee('هذا الحساب موقوف')->assertNoRedirect();

        $this->signIn($this->boss());
        Livewire::test(StaffForm::class, ['staff' => $staff->fresh()])->call('reactivate')->assertSee('مفعّل');
        Auth::guard('admin')->logout();
        $this->flushSession();
        $login('secret123')->assertRedirect(route('admin.two-factor.setup'));
    }

    public function test_a_password_reset_signs_out_the_open_session(): void
    {
        $staff = $this->staff(['orders']);
        $this->signIn($staff);
        $this->get('/admin/orders')->assertOk();
        $session = session()->all();

        $this->signIn($this->boss());
        Livewire::test(StaffForm::class, ['staff' => $staff])->set('new_password', 'second123')->call('resetPassword')->assertHasNoErrors();
        $this->assertTrue($staff->fresh()->must_change_password);
        $this->assertTrue(Hash::check('second123', $staff->fresh()->password));

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withSession($session)->get('/admin/orders')->assertRedirect(route('login'));
    }

    public function test_a_deleted_account_cannot_sign_in_and_its_name_stays_in_the_log(): void
    {
        $staff = $this->staff(['shop']);
        $this->signIn($staff);
        Livewire::test(Coupons::class)->set('code', 'HELLO10')->set('value', '10')->call('save')->assertHasNoErrors();

        $this->signIn($this->boss());
        Livewire::test(StaffList::class)->assertSee('محمود')->call('delete', $staff->id)->assertDontSee('staff@example.test');
        $this->assertTrue($staff->fresh()->trashed());
        $this->get('/admin/logs')->assertOk()->assertSee('محمود')->assertSee('إضافة كوبون')->assertSee('حذف موظف');
        $this->get('/admin/logs?admin='.$staff->id)->assertOk()->assertSee('HELLO10');

        Auth::guard('admin')->logout();
        Livewire::test(Login::class)->call('show', 'email')->set('email', 'staff@example.test')->set('password', 'secret123')
            ->call('loginWithPassword')->assertSee('البريد الإلكتروني أو كلمة المرور غير صحيحة.');
    }

    public function test_the_commission_needs_the_money_permission(): void
    {
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $product->forceFill(['status' => ProductStatus::Pending, 'commission_type' => null, 'commission_value' => null])->save();
        $product->images()->create(['path' => 'demo/art/pot.svg', 'position' => 0]);
        Setting::query()->whereIn('key', ['default_commission_type', 'default_commission_value'])->delete();

        $this->signIn($this->staff(['review']));
        $this->get('/admin/products/'.$product->id)->assertOk()->assertDontSee('id="c-type"', false)->assertSee('تغييرها يحتاج إلى صلاحية المالية.');
        // No default yet: nothing to approve with, and the browser cannot send one.
        Livewire::test(ProductReview::class, ['product' => $product->fresh()])->set('commission_type', 'percent')->assertForbidden();
        Livewire::test(ProductReview::class, ['product' => $product->fresh()])->call('approve')->assertHasErrors('commission_type');
        $this->assertSame(ProductStatus::Pending, $product->fresh()->status);

        Setting::write('default_commission_type', 'percent');
        Setting::write('default_commission_value', '12.00');
        Livewire::test(ProductReview::class, ['product' => $product->fresh()])->assertSee('12%')->call('approve')->assertHasNoErrors();
        $this->assertSame(ProductStatus::Approved, $product->fresh()->status);
        $this->assertEquals(12, (float) $product->fresh()->commission_value);

        Livewire::test(ProductReview::class, ['product' => $product->fresh()])->call('saveCommission')->assertForbidden();
        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->set('commission_value', '1')->assertForbidden();
        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->set('name', 'اسم جديد')->call('save')->assertHasNoErrors();
        $this->assertSame('اسم جديد', $product->fresh()->name);
        $this->assertEquals(12, (float) $product->fresh()->commission_value);

        $this->signIn($this->staff(['review', 'money'], 'both@example.test'));
        Livewire::test(ProductReview::class, ['product' => $product->fresh()])
            ->set('commission_type', 'percent')->set('commission_value', '7')->call('saveCommission')->assertHasNoErrors();
        $this->assertEquals(7, (float) $product->fresh()->commission_value);
        $this->assertSame(CommissionType::Percent, $product->fresh()->commission_type);
    }

    public function test_orders_staff_do_not_see_the_commission_or_open_the_buyer(): void
    {
        $this->taxedMerchant();
        $customer = Customer::query()->forceCreate(['phone' => '01051234567', 'name' => 'نورة', 'email' => 'sara@example.test']);
        $order = $this->placeOrder(['TF-POT' => 1], customerId: $customer->id);
        $link = 'href="'.route('admin.customers.show', $customer).'"';

        $this->signIn($this->staff(['orders']));
        $this->get('/admin/orders/'.$order->number)->assertOk()->assertDontSee(__('panel.orders.commission'))->assertDontSee(__('panel.orders.net'))->assertDontSee($link, false);
        $this->signIn($this->boss());
        $this->get('/admin/orders/'.$order->number)->assertOk()->assertSee(__('panel.orders.commission'))->assertSee(__('panel.orders.net'))->assertSee($link, false);
    }

    public function test_buyers_staff_cannot_erase_a_buyer(): void
    {
        $customer = Customer::query()->forceCreate(['phone' => '01051234567', 'name' => 'نورة']);
        $this->signIn($this->staff(['customers']));

        $this->get('/admin/customers/'.$customer->id)->assertOk()->assertDontSee(__('admin.customers.erase.button'));
        Livewire::test(EraseCustomer::class, ['customer' => $customer])->assertForbidden();
        $this->assertNotNull($customer->fresh()->name);
    }

    public function test_store_staff_stay_on_the_stores_own_products(): void
    {
        $merchant = $this->taxedMerchant(qty: 1);
        $theirs = $merchant->products()->sole();
        $own = OwnerStore::get()->products()->whereHas('variants')->firstOrFail();
        $own->variants()->first()->forceFill(['qty' => 0])->save();
        $this->signIn($this->staff(['store']));

        $this->get('/admin/stock/'.$own->variants()->first()->id)->assertOk();
        $this->get('/admin/stock/'.$theirs->variants()->first()->id)->assertForbidden();
        Livewire::test(StockCard::class, ['variant' => $theirs->variants()->first()])->assertForbidden();
        Livewire::test(ProductForm::class, ['product' => $theirs])->assertForbidden();
        Livewire::test(ProductList::class, ['store' => true])->assertOk();
        Livewire::test(ProductList::class)->assertForbidden();
        Livewire::test(LowStock::class)->assertOk()->assertSee($own->variants()->first()->sku)->assertDontSee('TF-POT');
        Livewire::test(LowStock::class)->set('merchant', (string) $merchant->id)->assertDontSee('TF-POT');

        // The shipping sheet changes prices of the "shop" part.
        Livewire::test(Import::class)->assertDontSee(__('import.shipping.hint'))->call('importSheet', 'shipping')->assertForbidden();
        $this->get('/admin/import/shipping')->assertForbidden();
        $this->signIn($this->staff(['store', 'shop'], 'both@example.test'));
        $this->get('/admin/import/shipping')->assertOk();
    }

    public function test_notifications_go_to_whoever_has_the_permission(): void
    {
        $boss = $this->boss();
        $orders = $this->staff(['orders']);
        $review = $this->staff(['review'], 'review@example.test');
        $keys = fn (Admin $a) => Inbox::of($a->fresh())->get()->map(fn ($n) => $n->data['key'])->all();

        $this->placeOrder(['TF-001' => 1]);
        app(Inbox::class)->admins('notifications.admin.new_merchant', ['name' => 'س'], '/admin/merchants', AdminPermission::Review);
        app(Inbox::class)->admins('backup.alert.failed', [], '/admin');

        $this->assertCount(3, $keys($boss));
        $this->assertSame(['notifications.admin.new_order'], $keys($orders));
        $this->assertSame(['notifications.admin.new_merchant'], $keys($review));

        // The rows follow the permission as it is now.
        $orders->forceFill(['permissions' => ['money']])->save();
        $this->assertSame([], $keys($orders));
    }

    public function test_home_shows_the_cards_of_the_permissions(): void
    {
        $this->signIn($this->staff(['review']));
        $this->get('/admin')->assertOk()->assertDontSee('tab=pending')->assertSee('status=pending', false);
        $this->signIn($this->staff(['money'], 'money@example.test'));
        $this->get('/admin')->assertOk()->assertDontSee('pcards')->assertSee('اختر القسم الذي تعمل عليه من القائمة.');
    }

    public function test_the_first_password_page_is_only_for_accounts_that_owe_it(): void
    {
        Livewire::test(Password::class)->assertForbidden();
        $this->signIn($this->boss());
        Livewire::test(Password::class)->assertForbidden();
    }

    public function test_the_migration_keeps_super_admins_and_its_way_back_locks_staff(): void
    {
        $path = 'database/migrations/2026_12_23_000001_add_staff_to_admins.php';
        $boss = $this->boss();
        $staff = $this->staff(['orders']);
        $this->artisan('migrate:rollback', ['--path' => $path])->assertSuccessful();

        $rows = DB::table('admins')->pluck('password', 'email');
        $this->assertTrue(Hash::check('secret123', $rows[$boss->email]));
        $this->assertFalse(Hash::check('secret123', $rows[$staff->email]), 'The old code gives every row full access.');

        DB::table('admins')->where('email', $staff->email)->delete();
        $this->artisan('migrate', ['--path' => $path])->assertSuccessful();
        $this->assertTrue($boss->fresh()->is_primary);
    }
}
