<?php

namespace Tests\Feature;

use App\Enums\MerchantOrderStatus;
use App\Models\Admin;
use App\Models\MerchantOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductRating;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Models\StockMovement;
use App\Notifications\Inbox;
use App\Orders\PlaceOrder;
use App\Orders\Transitions;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The one-time opening balances, and the trial orders deleted (docs/16-reports.md, part 7, D-559). */
class StoreOpeningTest extends TestCase
{
    use MakesOrders;

    private const ASK = 'Delete these orders and save these balances? This cannot be undone';

    /** @var list<string> */
    private array $skus;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeMail();
        Storage::fake('local');
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
        $this->skus = ProductVariant::query()->whereIn('product_id', Product::query()->visible()->where('has_variants', false)->pluck('id'))
            ->where('qty', '>', 5)->orderBy('id')->limit(2)->pluck('sku')->all();
    }

    /** Two cancelled orders, one of them rated, and a cancelled request with a photo: 1001 to 1003. */
    private function trials(): void
    {
        $first = $this->placeOrder([$this->skus[0] => 1]);
        $this->placeOrder([$this->skus[0] => 2, $this->skus[1] => 1]);
        $item = OrderItem::query()->firstOrFail();
        ProductRating::query()->create(['order_item_id' => $item->id, 'order_id' => $first->id, 'product_id' => $item->product_id, 'stars' => 1, 'status' => 'rejected']);
        Storage::disk('local')->put('requests/a.jpg', 'x');
        SpecialRequest::query()->create(['number' => PlaceOrder::nextNumber(), 'item' => 'مضرب بيض', 'name' => 'السيد', 'phone' => '01012345678',
            'city' => 'الجيزة', 'photo' => 'requests/a.jpg', 'status' => 'cancelled']);
        app(Inbox::class)->admins('alerts.admin.bell', ['name' => 'خلاط', 'n' => 1], '/admin/stock-alerts');
        foreach (Order::query()->get() as $order) {
            app(Transitions::class)->cancelUnreachable($order);
        }
    }

    /** @return array<string, mixed> What the command may change. */
    private function state(): array
    {
        return [
            'orders' => Order::query()->count(), 'items' => OrderItem::query()->count(), 'requests' => SpecialRequest::query()->count(),
            'ratings' => ProductRating::query()->count(), 'bell' => DatabaseNotification::query()->count(),
            'qty' => ProductVariant::withTrashed()->orderBy('id')->pluck('qty', 'sku')->all(),
            'lines' => StockMovement::query()->orderBy('id')->pluck('type', 'id')->all(), 'number' => Setting::read('order_number'),
            'photo' => Storage::disk('local')->exists('requests/a.jpg'),
        ];
    }

    public function test_the_trial_run_changes_nothing(): void
    {
        $this->trials();
        $before = $this->state();

        $this->artisan('store:opening', ['--last' => 1003, '--set' => [$this->skus[0].'=4']])
            ->expectsOutputToContain('1001, 1002')->expectsOutputToContain('TRIAL OK')->assertSuccessful();

        $this->assertSame($before, $this->state());
    }

    public function test_the_run_leaves_opening_lines_only_and_the_next_order_is_1001(): void
    {
        $this->trials();
        $was = ProductVariant::withTrashed()->pluck('qty', 'sku')->all();
        $oldId = (int) Order::query()->max('id');

        $this->artisan('store:opening', ['--last' => 1003, '--set' => [$this->skus[0].'=4', $this->skus[1].'=0'], '--run' => true])
            ->expectsConfirmation(self::ASK, 'yes')->expectsOutputToContain('OPENING DONE')->assertSuccessful();

        $after = $this->state();
        $this->assertSame([0, 0, 0, 0, '1000', false], [$after['orders'], $after['items'], $after['requests'], $after['ratings'], $after['number'], $after['photo']]);
        $this->assertSame(['alerts.admin.bell'], DatabaseNotification::query()->get()->map(fn ($n) => $n->data['key'])->all());
        $this->assertEquals(array_merge($was, [$this->skus[0] => 4, $this->skus[1] => 0]), $after['qty']);
        $this->assertSame(['opening'], array_values(array_unique($after['lines'])));
        $this->assertCount(ProductVariant::withTrashed()->count(), $after['lines']);
        foreach (ProductVariant::withTrashed()->with('movements')->get() as $variant) {
            $this->assertSame([[$variant->qty, $variant->qty]], $variant->movements->map(fn ($m) => [$m->qty, $m->balance])->all());
        }

        // The first real order: number 1001, an id no trial order had, and its sale on the card.
        $order = $this->placeOrder([$this->skus[0] => 1]);
        $this->assertSame(1001, $order->number);
        $this->assertGreaterThan($oldId, $order->id);
        $this->assertSame(3, ProductVariant::query()->where('sku', $this->skus[0])->value('qty'));
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/stock/'.ProductVariant::query()->where('sku', $this->skus[0])->value('id'))->assertOk()->assertSee('رصيد افتتاحي');

        // Run again by mistake: the last number is not the same, so the real order stays.
        $this->artisan('store:opening', ['--last' => 1003, '--run' => true])->expectsOutputToContain('last number given out is 1001')->assertFailed();
        $this->assertSame(1, Order::query()->count());
    }

    public function test_it_stops_when_someone_ordered_since_or_an_order_is_not_cancelled(): void
    {
        $this->trials();
        $this->placeOrder([$this->skus[1] => 1]);
        $before = $this->state();

        $this->artisan('store:opening', ['--last' => 1003, '--run' => true])->expectsOutputToContain('last number given out is 1004')->assertFailed();
        $this->artisan('store:opening', ['--run' => true])->expectsOutputToContain('last number given out is 1004')->assertFailed();
        $this->artisan('store:opening', ['--last' => 1004, '--run' => true])->expectsOutputToContain('not cancelled: 1004')->assertFailed();
        $this->assertSame($before, $this->state());
        $this->assertSame(MerchantOrderStatus::New, MerchantOrder::query()->latest('id')->first()->status);
    }

    public function test_any_is_for_staging_only(): void
    {
        $this->placeOrder([$this->skus[1] => 1]);

        $this->app['env'] = 'production';
        $this->artisan('store:opening', ['--last' => 1001, '--any' => true, '--run' => true])->expectsOutputToContain('--any is not allowed')->assertFailed();
        $this->assertSame(1, Order::query()->count());

        $this->app['env'] = 'staging';
        $this->artisan('store:opening', ['--last' => 1001, '--any' => true, '--run' => true])->expectsConfirmation(self::ASK, 'yes')->assertSuccessful();
        $this->assertSame(0, Order::query()->count());
    }

    public function test_no_answer_or_a_wrong_sku_changes_nothing(): void
    {
        $this->trials();
        $before = $this->state();

        $this->artisan('store:opening', ['--last' => 1003, '--run' => true])->expectsConfirmation(self::ASK, 'no')->assertFailed();
        foreach (['NO-SUCH-SKU=2', $this->skus[0], $this->skus[0].'=-1'] as $set) {
            $this->artisan('store:opening', ['--last' => 1003, '--set' => [$set], '--run' => true])->expectsOutputToContain('STOPPED, nothing changed')->assertFailed();
        }
        $this->assertSame($before, $this->state());
    }
}
