<?php

namespace Tests\Feature;

use App\Account\Customer as BuyerAccount;
use App\Auth\LogSmsSender;
use App\Cart\Cart;
use App\Http\Middleware\SecurityHeaders;
use App\Livewire\Admin\EraseCustomer;
use App\Livewire\Checkout;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\PhoneCode;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Backup\Events\BackupHasFailed;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Section 09: headers, the checkout limit, logs, backup alerts and removing a buyer's data (docs/09-security.md). */
class SecurityTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::query()->firstOrCreate(['email' => 'boss@example.test'], ['name' => 'المدير', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    public function test_security_headers_on_store_and_panel_pages(): void
    {
        foreach (['/', '/products', '/admin/login', '/merchant/login'] as $page) {
            $response = $this->get($page)->assertOk();
            foreach (SecurityHeaders::HEADERS as $name => $value) {
                $response->assertHeader($name, $value);
            }
            // HSTS only over https on staging and production (part 4.1).
            $response->assertHeaderMissing('Strict-Transport-Security');
        }
    }

    public function test_checkout_stops_the_eleventh_order_in_an_hour(): void
    {
        $key = 'checkout:127.0.0.1';
        $fill = fn () => Livewire::test(Checkout::class)
            ->set('name', 'سارة أحمد')->set('phone', '0551234567')->set('city', 'جدة')->set('area', 'الروضة')->set('address', 'شارع 12، مبنى 4')
            ->call('next')->call('next');

        app(Cart::class)->set('TF-001', 1);
        $fill()->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame(1, RateLimiter::attempts($key));

        for ($i = 1; $i < Checkout::MAX_ORDERS; $i++) {
            RateLimiter::hit($key, Checkout::ORDERS_WINDOW);
        }
        $this->app->forgetScopedInstances();
        app(Cart::class)->set('TF-001', 1);
        $fill()->call('confirm')->assertHasErrors('confirm')->assertSee('حاولت كثير، جرب بعد شوي.')->assertNoRedirect();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_buyer_sign_in_renews_the_session_and_keeps_the_cart(): void
    {
        // M-4 (docs/09-security.md): Laravel's Auth::login gives a new session id; the cart stays.
        $this->startSession();
        app(Cart::class)->set('TF-001', 2);
        $before = session()->getId();

        app(BuyerAccount::class)->login('0551234567');

        $this->assertNotSame($before, session()->getId());
        $this->app->forgetScopedInstances();
        $this->assertSame(2, app(Cart::class)->quantity('TF-001'));
    }

    public function test_log_sms_sender_keeps_the_number_and_text_out_of_production_logs(): void
    {
        Log::spy();
        $this->app['env'] = 'production';

        (new LogSmsSender)->send('0551234567', 'رمز الدخول 1234');

        Log::shouldHaveReceived('warning')->once()->with('SMS not sent: SMS_DRIVER=log.');
        Log::shouldNotHaveReceived('info');
    }

    public function test_backup_failure_sends_a_text_without_the_reason(): void
    {
        $sms = $this->fakeSms();
        config(['backup.alert_phone' => '0500000001']);

        event(new BackupHasFailed(new Exception('disk full on backups')));

        $this->assertSame([['0500000001', __('backup.alert.failed')]], $sms->sent);
        $this->assertStringNotContainsString('disk full', $sms->sent[0][1]);
    }

    public function test_nightly_backup_refuses_to_run_unencrypted_on_production(): void
    {
        $sms = $this->fakeSms();
        $this->app['env'] = 'production';
        config(['backup.backup.password' => null, 'backup.alert_phone' => '0500000001']);

        $this->artisan('backup:nightly')->assertExitCode(1);

        $this->assertSame([['0500000001', __('backup.alert.no_password')]], $sms->sent);
    }

    public function test_admin_removes_a_buyers_personal_data_and_keeps_the_orders(): void
    {
        $customer = Customer::query()->forceCreate(['phone' => '0551234567', 'name' => 'نورة']);
        $customer->addresses()->forceCreate(['name' => 'نورة', 'phone' => '0551234567', 'city' => 'جدة', 'area' => 'الروضة', 'address' => 'شارع 12']);
        PhoneCode::query()->forceCreate(['phone' => '0551234567', 'guard' => 'customer', 'code_hash' => 'x', 'expires_at' => now()->addMinutes(5)]);
        $order = $this->placeOrder(['TF-001' => 1], '0551234567', $customer->id);
        $total = $order->total;
        $admin = $this->admin();

        // An order that has not finished blocks the removal (part 7).
        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee('مسح البيانات الشخصية');
        Livewire::test(EraseCustomer::class, ['customer' => $customer])
            ->call('ask')->assertSee('ما يرجع.')
            ->call('erase')->assertHasErrors('erase')->assertSee('عنده طلبات ما خلصت ('.$order->number.')');
        $this->assertSame('نورة', $customer->fresh()->name);

        MerchantOrder::query()->where('order_id', $order->id)->update(['status' => 'delivered', 'delivered_at' => now()]);
        Livewire::test(EraseCustomer::class, ['customer' => $customer])
            ->call('ask')->call('erase')->assertRedirect(route('admin.customers'));

        $gone = Customer::withTrashed()->find($customer->id);
        $this->assertTrue($gone->trashed());
        $this->assertNull($gone->name);
        $this->assertSame('deleted-'.$customer->id, $gone->phone);
        $this->assertSame(0, $gone->addresses()->count());
        $this->assertSame(0, PhoneCode::query()->where('phone', '0551234567')->count());

        $order->refresh();
        $this->assertSame(['محذوف', 'deleted', 'جدة', 'محذوف', 'محذوف', null], [$order->name, $order->phone, $order->city, $order->area, $order->address, $order->note]);
        $this->assertSame($total, $order->total);

        $log = AdminLog::query()->where('action', 'customer.erased')->sole();
        $this->assertSame([$admin->id, 'customer', $customer->id], [$log->admin_id, $log->subject_type, (int) $log->subject_id]);
        $this->assertStringNotContainsString('0551234567', json_encode($log->toArray(), JSON_UNESCAPED_UNICODE));

        // The page is gone, and the log names the action.
        $this->get(route('admin.customers.show', $customer->id))->assertNotFound();
        $this->get('/admin/logs')->assertSee('مسح بيانات مشتري');
    }
}
