<?php

namespace Tests\Feature;

use App\Admin\Commission;
use App\Admin\EraseCustomer;
use App\Admin\MerchantChanges;
use App\Admin\MerchantReview;
use App\Admin\ProductReview;
use App\Backups\AlertOwner;
use App\Enums\CommissionType;
use App\Enums\MerchantOrderStatus as S;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Http\Middleware\AdminIdleTimeout;
use App\Livewire\Admin\PayoutShow;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Merchant\StaffList;
use App\Livewire\Merchant\StoreChangesForm;
use App\Livewire\NotificationBell;
use App\Livewire\NotificationList;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\MerchantUser;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\Inbox;
use App\Orders\Transitions;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** In-site notifications for admins, merchants and their staff, and Google buyers (docs/15-pre-launch.md, part 9). */
class NotificationsTest extends TestCase
{
    use MakesOrders;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function admin(string $email = 'boss@example.test'): Admin
    {
        return Admin::query()->firstWhere('email', $email) ?? Admin::createPrimary(['name' => 'المدير', 'email' => $email, 'password' => 'secret123']);
    }

    private function asAdmin(Admin $admin): void
    {
        $this->flushSession();
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    /** The store confirms the order with the buyer, so its merchants hear of it (docs/15-pre-launch.md, part 20.5). */
    private function confirmAsAdmin(Order $order): Order
    {
        $this->asAdmin($this->admin());
        app(Transitions::class)->confirmOrder($order);

        return $order;
    }

    private function staff(Merchant $merchant, array $permissions, string $phone): MerchantUser
    {
        $staff = $merchant->users()->create(['name' => 'موظف '.$phone, 'email' => $phone.'@example.test', 'phone' => $phone, 'password' => 'secret123', 'permissions' => $permissions]);
        $staff->forceFill(['is_primary' => false])->save();

        return $staff;
    }

    /** The demo merchant with the data a change request needs, and tax off. */
    private function readyMerchant(): Merchant
    {
        $merchant = $this->taxedMerchant();
        $merchant->forceFill(['cr_number' => '1010123456', 'iban' => 'EG380019000500000000263180002', 'tax_enabled' => false])->save();

        return $merchant;
    }

    private function primary(Merchant $merchant): MerchantUser
    {
        return $merchant->users()->where('is_primary', true)->sole();
    }

    private function buyer(): Customer
    {
        return Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'سارة']);
    }

    /** @return list<string> The lang keys of an account's rows, oldest first. */
    private function keys($user): array
    {
        return Inbox::of($user)->get()->reverse()->map(fn (DatabaseNotification $n) => $n->data['key'])->values()->all();
    }

    private function move(MerchantOrder $part, S $to, string $who, ?string $reason = null): void
    {
        if ($who === Transitions::ADMIN) {
            $this->asAdmin($this->admin());
        }
        // Nothing ships before the store confirms it with the buyer (docs/15-pre-launch.md, part 20).
        if ($to === S::Shipped && $part->fresh()->status === S::New) {
            $this->confirm($part);
        }
        app(Transitions::class)->move($part->fresh(), $part->fresh()->status, $to, $who, $reason);
    }

    public function test_an_order_reaches_the_admins_the_staff_with_orders_and_the_buyer_without_a_merchant_name(): void
    {
        $boss = $this->admin();
        $second = $this->admin('two@example.test');
        $merchant = $this->taxedMerchant();
        $orders = $this->staff($merchant, ['orders'], '01051111111');
        $products = $this->staff($merchant, ['products'], '01052222222');
        $buyer = $this->buyer();

        $order = $this->placeOrder(['TF-POT' => 1], customerId: $buyer->id);

        foreach ([$boss, $second] as $admin) {
            $this->assertSame(['notifications.admin.new_order'], $this->keys($admin));
        }
        // Merchants hear of it once the store confirms it with the buyer (docs/15-pre-launch.md, part 20.5, D-412).
        $this->assertSame([], $this->keys($this->primary($merchant)));
        $this->asAdmin($boss);
        app(Transitions::class)->confirmOrder($order);
        $this->assertSame(['orders.notify.merchant_new.title'], $this->keys($this->primary($merchant)));
        $this->assertSame(['orders.notify.merchant_new.title'], $this->keys($orders));
        $this->assertSame([], $this->keys($products));
        $this->assertSame([], $this->keys($buyer), 'The buyer gets the email for a new order, not a notification.');
        $row = Inbox::of($orders)->sole();
        $this->assertSame('/merchant/orders/'.$order->number, $row->data['url']);
        $this->assertSame('لديك طلب جديد رقم '.$order->number, Inbox::text($row));

        $part = $order->merchantOrders()->sole();
        $this->move($part, S::Shipped, Transitions::MERCHANT);
        $this->move($part, S::Delivered, Transitions::MERCHANT);
        $rows = Inbox::of($buyer)->get();
        $this->assertSame(['orders.notify.delivered.title', 'orders.notify.shipped.title'], $rows->map(fn ($n) => $n->data['key'])->all());
        $this->assertSame('/account/orders/'.$order->number, $rows->first()->data['url']);
        foreach ($rows as $n) {
            $this->assertStringNotContainsString($merchant->trade_name, Inbox::text($n).json_encode($n->data, JSON_UNESCAPED_UNICODE));
        }

        // A correction and moving forward again send nothing new (D-209).
        $this->move($part, S::Shipped, Transitions::ADMIN);
        $this->move($part, S::Delivered, Transitions::ADMIN);
        $this->assertCount(2, Inbox::of($buyer)->get());
    }

    public function test_cancellations(): void
    {
        $boss = $this->admin();
        $merchant = $this->taxedMerchant();
        $buyer = $this->buyer();

        // The merchant cancels a shipment: the buyer and the admins hear of it.
        $order = $this->placeOrder(['TF-POT' => 1], customerId: $buyer->id);
        $this->move($order->merchantOrders()->sole(), S::Cancelled, Transitions::MERCHANT, 'نفدت الكمية');
        $this->assertSame(['orders.notify.cancelled_part.title'], $this->keys($buyer));
        $this->assertSame(['notifications.admin.new_order', 'notifications.admin.merchant_cancelled'], $this->keys($boss));
        $this->assertSame('ألغى بيت القدور شحنة من الطلب رقم '.$order->number, Inbox::text(Inbox::of($boss)->first()));

        // The admin cancels one: no notification for the admins.
        $second = $this->placeOrder(['TF-POT' => 1], customerId: $buyer->id);
        $this->move($second->merchantOrders()->sole(), S::Cancelled, Transitions::ADMIN, 'طلب المشتري بالهاتف');
        $this->assertSame(['notifications.admin.new_order', 'notifications.admin.merchant_cancelled', 'notifications.admin.new_order'], $this->keys($boss));

        // The buyer cancels the whole order: the merchant and the buyer hear of it.
        // Before the store confirms it, the merchant never saw it, so hears nothing (D-412).
        $unseen = $this->placeOrder(['TF-POT' => 1], customerId: $buyer->id);
        app(Transitions::class)->cancelByBuyer($unseen);
        $this->assertSame([], $this->keys($this->primary($merchant)));
        $third = $this->placeOrder(['TF-POT' => 1], customerId: $buyer->id);
        $this->confirm($third);
        app(Transitions::class)->cancelByBuyer($third);
        $this->assertSame('orders.notify.cancelled_all.title', Inbox::of($buyer)->first()->data['key']);
        $this->assertSame('orders.notify.merchant_cancelled.title', Inbox::of($this->primary($merchant))->first()->data['key']);
    }

    public function test_a_guest_order_writes_nothing_for_any_buyer(): void
    {
        $this->taxedMerchant();
        $buyer = $this->buyer();
        $order = $this->placeOrder(['TF-POT' => 1]);
        $this->move($order->merchantOrders()->sole(), S::Shipped, Transitions::MERCHANT);

        $this->assertSame(0, DatabaseNotification::query()->where('notifiable_type', $buyer->getMorphClass())->count());
    }

    public function test_decisions_reach_the_primary_account_or_the_staff_with_the_permission(): void
    {
        $merchant = $this->readyMerchant();
        $merchant->forceFill(['status' => MerchantStatus::Pending])->save();
        $primary = $this->primary($merchant);
        $products = $this->staff($merchant, ['products'], '01052222222');
        $store = $this->staff($merchant, ['store'], '01053333333');
        $reports = $this->staff($merchant, ['reports'], '01054444444');

        $this->asAdmin($this->admin());
        MerchantReview::approve($merchant->fresh());
        $this->assertSame(['orders.notify.merchant.approved.title'], $this->keys($primary));
        $this->assertSame([], $this->keys($products), 'Decisions on the store itself are for the primary account only.');
        $this->assertSame('/merchant', Inbox::of($primary)->first()->data['url']);

        $product = new Product(['category_id' => Category::query()->first()->id, 'name' => 'صحن تقديم', 'description' => 'صحن', 'weight' => '1.500']);
        $product->merchant()->associate($merchant);
        $product->forceFill(['status' => ProductStatus::Pending])->save();
        $product->variants()->create(['sku' => 'TF-PLATE', 'price' => '30.00', 'qty' => 3]);

        ProductReview::approve($product, new Commission(CommissionType::Percent, '10.000'));
        ProductReview::suspend($product->fresh(), 'صور غير واضحة');
        ProductReview::reactivate($product->fresh());
        $this->assertSame(['orders.notify.merchant.product_approved.title', 'orders.notify.merchant.product_suspended.title', 'notifications.merchant.product_reactivated'], $this->keys($products));
        $this->assertSame([], $this->keys($store));
        $this->assertSame('/merchant/products/'.$product->id, Inbox::of($products)->first()->data['url']);
        $this->assertSame('عاد منتج "صحن تقديم" إلى الظهور', Inbox::text(Inbox::of($products)->first()));

        $this->signIn($store);
        Livewire::test(StoreChangesForm::class)->set('trade_name', 'بيت القدور الجديد')->call('submit')->assertHasNoErrors();
        $this->asAdmin($this->admin());
        MerchantChanges::approve($merchant->fresh()->pendingChange()->sole());
        $this->assertSame(['orders.notify.merchant.change_approved.title'], $this->keys($store));
        $this->assertSame('/merchant/store', Inbox::of($store)->first()->data['url']);

        $this->asAdmin($this->admin());
        Livewire::test(PayoutShow::class, ['merchant' => $merchant->fresh()])
            ->call('add')->set('amount', '120.5')->set('paid_on', now()->display()->format('Y-m-d'))->call('save')->assertHasNoErrors();
        $this->assertSame(['notifications.merchant.payout_to'], $this->keys($reports));
        $this->assertSame('سُجّل تحويل إليك بمبلغ 120.50 ج.م', Inbox::text(Inbox::of($reports)->first()));
        $this->assertNotContains('notifications.merchant.payout_to', $this->keys($products), 'The payouts page needs the reports permission.');
    }

    private function signIn(MerchantUser $user): void
    {
        $this->flushSession();
        $this->actingAs($user, 'merchant');
    }

    public function test_merchant_requests_tell_the_admins_once_while_they_wait(): void
    {
        $boss = $this->admin();
        $merchant = $this->readyMerchant();
        $this->signIn($this->primary($merchant));

        Livewire::test(ProductForm::class, ['forMerchant' => true])
            ->set('name', 'صحن تقديم')->set('description', 'صحن للتجربة')->set('weight', '0.8')->set('category_id', (string) Category::query()->first()->id)
            ->set('newPhotos', [UploadedFile::fake()->image('a.jpg', 300, 300)])->set('variants.0.price', '30')
            ->call('save')->assertHasNoErrors();
        $new = Product::query()->where('name', 'صحن تقديم')->sole();
        Livewire::test(ProductForm::class, ['product' => $new, 'forMerchant' => true])->set('description', 'وصف أوضح')->call('save')->assertHasNoErrors();
        $this->assertSame(['notifications.admin.new_product'], $this->keys($boss));
        $this->assertSame('/admin/products/'.$new->id, Inbox::of($boss)->first()->data['url']);

        $approved = $merchant->products()->where('name', 'قدر كبير')->sole();
        $approved->images()->create(['path' => 'demo/art/pot.svg', 'position' => 0]);
        Livewire::test(ProductForm::class, ['product' => $approved, 'forMerchant' => true])->set('description', 'تعديل أول')->call('save')->assertHasNoErrors();
        Livewire::test(ProductForm::class, ['product' => $approved->fresh(), 'forMerchant' => true])->set('description', 'تعديل ثان')->call('save')->assertHasNoErrors();
        $this->assertSame(['notifications.admin.new_product', 'notifications.admin.new_revision'], $this->keys($boss));
        $this->assertSame('/admin/products/'.$approved->id.'/revision', Inbox::of($boss)->first()->data['url']);

        Livewire::test(StoreChangesForm::class)->set('trade_name', 'اسم جديد')->call('submit')->assertHasNoErrors();
        Livewire::test(StoreChangesForm::class)->set('trade_name', 'اسم أحدث')->call('submit')->assertHasNoErrors();
        $this->assertSame(['notifications.admin.new_product', 'notifications.admin.new_revision', 'notifications.admin.change_request'], $this->keys($boss));
        $this->assertSame('طلب تعديل بيانات من بيت القدور', Inbox::text(Inbox::of($boss)->first()));
    }

    public function test_a_failed_backup_tells_every_admin(): void
    {
        $boss = $this->admin();
        app(AlertOwner::class)->send('failed');

        $row = Inbox::of($boss)->sole();
        $this->assertSame(__('backup.alert.failed'), Inbox::text($row));
        $this->assertSame('/admin', $row->data['url']);
    }

    public function test_the_bell_counts_opens_and_marks_read_only_on_click(): void
    {
        $merchant = $this->taxedMerchant();
        $primary = $this->primary($merchant);
        for ($i = 0; $i < 10; $i++) {
            $this->confirmAsAdmin($this->placeOrder(['TF-POT' => 1]));
        }
        $this->signIn($primary);

        $bell = Livewire::test(NotificationBell::class, ['area' => 'merchant'])
            ->assertSee('9+')->assertSee('الإشعارات، 10 غير مقروءة')
            ->call('toggle')->assertSee('لديك طلب جديد رقم')->assertSee(route('merchant.notifications'));
        $this->assertSame(10, Inbox::of($primary)->whereNull('read_at')->count(), 'Opening the menu marks nothing read (D-256).');
        $this->get('/merchant/notifications')->assertOk()->assertSee('اجعل الكل مقروءاً');
        $this->assertSame(10, Inbox::of($primary)->whereNull('read_at')->count());

        $first = Inbox::of($primary)->first();
        $this->get(route('merchant.notifications.open', $first->id))->assertRedirect(url($first->data['url']));
        $this->assertNotNull($first->fresh()->read_at);
        $bell->call('$refresh')->assertSee('الإشعارات، 9 غير مقروءة');

        // Another store's account cannot open it, nor see it.
        $other = new Merchant(['trade_name' => 'متجر آخر', 'contact_name' => 'تاجر', 'phone' => '01077777777', 'email' => 'other@example.test']);
        $other->forceFill(['status' => MerchantStatus::Approved])->save();
        $stranger = $other->users()->create(['name' => 'غريب', 'email' => 'other@example.test', 'phone' => '01077777777', 'password' => 'secret123']);
        $stranger->forceFill(['is_primary' => true])->save();
        $this->signIn($stranger);
        $this->get(route('merchant.notifications.open', $first->id))->assertNotFound();
        Livewire::test(NotificationBell::class, ['area' => 'merchant'])->assertDontSee('9+')->assertSee('aria-label="الإشعارات"', false);

        // "Mark all read" is per account.
        $boss = $this->admin();
        $this->asAdmin($boss);
        Livewire::test(NotificationList::class, ['area' => 'admin'])->call('readAll');
        $this->assertSame(9, Inbox::of($primary)->whereNull('read_at')->count());
        $this->assertSame(0, Inbox::of($boss)->whereNull('read_at')->count());
        $this->signIn($primary);
        Livewire::test(NotificationBell::class, ['area' => 'merchant'])->call('toggle')->call('readAll')->assertDontSee('غير مقروءة');
        $this->assertSame(0, Inbox::of($primary)->whereNull('read_at')->count());
    }

    public function test_staff_lose_rows_with_a_permission_and_with_the_account(): void
    {
        $merchant = $this->taxedMerchant();
        $staff = $this->staff($merchant, ['orders', 'products'], '01051111111');
        $order = $this->confirmAsAdmin($this->placeOrder(['TF-POT' => 1]));
        $row = Inbox::of($staff)->sole();

        $staff->forceFill(['permissions' => ['products']])->save();
        $this->assertSame(0, Inbox::of($staff->fresh())->count());
        $this->signIn($staff->fresh());
        $this->get(route('merchant.notifications.open', $row->id))->assertNotFound();

        $this->signIn($this->primary($merchant));
        Livewire::test(StaffList::class)->call('delete', $staff->id);
        $this->assertSame(0, DatabaseNotification::query()->where('notifiable_type', $staff->getMorphClass())->where('notifiable_id', $staff->id)->count());
        $this->assertSame(1, Inbox::of($this->primary($merchant))->count(), 'The primary account keeps its own row of order '.$order->number.'.');
    }

    public function test_rows_older_than_30_days_are_deleted(): void
    {
        $boss = $this->admin();
        $this->taxedMerchant();
        $this->placeOrder(['TF-POT' => 1]);
        $this->travel(29)->days();
        $this->placeOrder(['TF-POT' => 1]);
        $this->travel(2)->days();

        Artisan::call('notifications:prune');
        $this->assertCount(1, Inbox::of($boss)->get());
    }

    public function test_erasing_a_buyer_deletes_their_notifications(): void
    {
        $this->taxedMerchant();
        $buyer = $this->buyer();
        $order = $this->placeOrder(['TF-POT' => 1], customerId: $buyer->id);
        $part = $order->merchantOrders()->sole();
        $this->move($part, S::Shipped, Transitions::MERCHANT);
        $this->move($part, S::Delivered, Transitions::MERCHANT);
        $this->assertSame(2, Inbox::of($buyer)->count());

        $this->asAdmin($this->admin());
        EraseCustomer::run($buyer);
        $this->assertSame(0, DatabaseNotification::query()->where('notifiable_type', $buyer->getMorphClass())->count());
    }

    public function test_the_store_shows_the_bell_to_a_signed_in_buyer_only(): void
    {
        $this->get('/')->assertOk()->assertDontSee('bell-btn');
        $this->get('/account/notifications')->assertRedirect(route('login'));

        $this->actingAs($this->buyer(), 'customer');
        $this->get('/')->assertOk()->assertSee('bell-btn');
        $this->get('/account/notifications')->assertOk()->assertSee('لا توجد إشعارات.');
    }

    public function test_a_store_waiting_for_review_opens_its_notifications(): void
    {
        $merchant = $this->taxedMerchant();
        $merchant->forceFill(['status' => MerchantStatus::Rejected])->save();
        $this->signIn($this->primary($merchant));

        $this->get('/merchant/notifications')->assertOk()->assertSee('لا توجد إشعارات.');
        $this->get('/merchant/status')->assertOk()->assertSee('bell-btn');
    }

    public function test_the_bell_refresh_never_keeps_an_admin_signed_in(): void
    {
        $this->assertNotContains(AdminIdleTimeout::class, Livewire::getPersistentMiddleware());

        $boss = $this->admin();
        $this->asAdmin($boss);
        Auth::guard('admin')->login($boss);
        $this->get('/admin')->assertOk()->assertSee('bell-btn');
        for ($i = 0; $i < 3; $i++) {
            $this->travel(50)->minutes();
            Livewire::test(NotificationBell::class, ['area' => 'admin'])->assertOk();
        }
        $this->get('/admin')->assertRedirect('/login');
    }
}
