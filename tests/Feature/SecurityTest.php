<?php

namespace Tests\Feature;

use App\Account\Customer as BuyerAccount;
use App\Cart\Cart;
use App\Http\Middleware\SecurityHeaders;
use App\Livewire\Admin\EraseCustomer;
use App\Livewire\Checkout;
use App\Mail\BackupAlert;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\MerchantOrder;
use App\Models\Order;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    public function test_security_headers_on_store_and_panel_pages(): void
    {
        foreach (['/', '/products', '/merchant/register', '/login'] as $page) {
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
            ->set('name', 'سارة أحمد')->set('phone', '01051234567')->set('email', 'sara@example.test')->set('city', 'الجيزة')->set('area', 'الروضة')->set('address', 'شارع 12، مبنى 4')
            ->call('next')->call('next')->set('terms', true);

        app(Cart::class)->set('TF-001', 1);
        $fill()->call('confirm')->assertRedirect('/checkout/done');
        $this->assertSame(1, RateLimiter::attempts($key));

        for ($i = 1; $i < Checkout::MAX_ORDERS; $i++) {
            RateLimiter::hit($key, Checkout::ORDERS_WINDOW);
        }
        $this->app->forgetScopedInstances();
        app(Cart::class)->set('TF-001', 1);
        $fill()->call('confirm')->assertHasErrors('confirm')->assertSee('محاولات كثيرة، حاول بعد قليل.')->assertNoRedirect();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_buyer_sign_in_renews_the_session_and_keeps_the_cart(): void
    {
        // M-4 (docs/09-security.md): Laravel's Auth::login gives a new session id; the cart stays.
        $this->startSession();
        app(Cart::class)->set('TF-001', 2);
        $before = session()->getId();

        app(BuyerAccount::class)->loginWithGoogle('g-1', 'sara@example.test', 'سارة', true);

        $this->assertNotSame($before, session()->getId());
        $this->app->forgetScopedInstances();
        $this->assertSame(2, app(Cart::class)->quantity('TF-001'));
    }

    public function test_backup_failure_sends_an_email_without_the_reason(): void
    {
        Mail::fake();
        config(['mail.alert_to' => 'alerts@example.test']);

        event(new BackupHasFailed(new Exception('disk full on backups')));

        Mail::assertSent(BackupAlert::class, fn (BackupAlert $mail) => $mail->text === __('backup.alert.failed')
            && ! str_contains($mail->text, 'disk full'));
    }

    public function test_nightly_backup_refuses_to_run_unencrypted_on_production(): void
    {
        Mail::fake();
        $this->app['env'] = 'production';
        config(['backup.backup.password' => null, 'mail.alert_to' => 'alerts@example.test']);

        $this->artisan('backup:nightly')->assertExitCode(1);

        Mail::assertSent(BackupAlert::class, fn (BackupAlert $mail) => $mail->text === __('backup.alert.no_password'));
    }

    public function test_admin_removes_a_buyers_personal_data_and_keeps_the_orders(): void
    {
        $customer = Customer::query()->forceCreate(['phone' => '01051234567', 'name' => 'نورة', 'email' => 'noura@example.test', 'google_id' => 'g-77']);
        $customer->addresses()->forceCreate(['name' => 'نورة', 'phone' => '01051234567', 'city' => 'الجيزة', 'area' => 'الروضة', 'address' => 'شارع 12']);
        $order = $this->placeOrder(['TF-001' => 1], '01051234567', $customer->id, email: 'noura@example.test');
        $total = $order->total;
        $admin = $this->admin();

        // An order that has not finished blocks the removal (part 7).
        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee('حذف البيانات الشخصية');
        Livewire::test(EraseCustomer::class, ['customer' => $customer])
            ->call('ask')->assertSee('لا يمكن التراجع.')
            ->call('erase')->assertHasErrors('erase')->assertSee('لديه طلبات لم تكتمل بعد ('.$order->number.')');
        $this->assertSame('نورة', $customer->fresh()->name);

        MerchantOrder::query()->where('order_id', $order->id)->update(['status' => 'delivered', 'delivered_at' => now()]);
        Livewire::test(EraseCustomer::class, ['customer' => $customer])
            ->call('ask')->call('erase')->assertRedirect(route('admin.customers'));

        $gone = Customer::withTrashed()->find($customer->id);
        $this->assertTrue($gone->trashed());
        $this->assertNull($gone->name);
        // Email and Google link go too (docs/14-egypt.md, part 2).
        $this->assertSame([null, null, null], [$gone->phone, $gone->email, $gone->google_id]);
        $this->assertSame(0, $gone->addresses()->count());

        $order->refresh();
        $this->assertSame(['محذوف', 'deleted', null, 'الجيزة', 'محذوف', 'محذوف', null], [$order->name, $order->phone, $order->email, $order->city, $order->area, $order->address, $order->note]);
        $this->assertSame($total, $order->total);

        $log = AdminLog::query()->where('action', 'customer.erased')->sole();
        $this->assertSame([$admin->id, 'customer', $customer->id], [$log->admin_id, $log->subject_type, (int) $log->subject_id]);
        $this->assertStringNotContainsString('01051234567', json_encode($log->toArray(), JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('noura@example.test', json_encode($log->toArray(), JSON_UNESCAPED_UNICODE));

        // The page is gone, and the log names the action.
        $this->get(route('admin.customers.show', $customer->id))->assertNotFound();
        $this->get('/admin/logs')->assertSee('حذف بيانات مشترٍ');
    }
}
