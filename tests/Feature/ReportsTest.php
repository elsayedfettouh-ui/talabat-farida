<?php

namespace Tests\Feature;

use App\Admin\ProductData;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\StockCard as AdminCard;
use App\Livewire\Admin\StockRequests;
use App\Livewire\Merchant\StockCard as MerchantCard;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Merchant;
use App\Models\MerchantOrder;
use App\Models\MerchantPayout;
use App\Models\MerchantUser;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StockRequest;
use App\Notifications\Inbox;
use App\Orders\SalesReport;
use App\Orders\Transitions;
use App\Payments\Payouts;
use App\Reports\Tables;
use App\Stock\LowStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Sales reports, the merchant's ledger, the item card and stock requests (docs/16-reports.md). */
class ReportsTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function move(MerchantOrder $part, S $to, ?string $reason = null): void
    {
        if (! Auth::guard('admin')->check()) {
            $this->admin();
        }
        // Nothing ships before the store confirms it with the buyer (docs/15-pre-launch.md, part 20).
        if ($to === S::Shipped && $part->fresh()->status === S::New) {
            $this->confirm($part);
        }
        app(Transitions::class)->move($part->fresh(), $part->fresh()->status, $to, Transitions::ADMIN, $reason);
    }

    private function deliver(MerchantOrder $part): void
    {
        $this->move($part, S::Shipped);
        $this->move($part, S::Delivered);
    }

    private function pot(): ProductVariant
    {
        return ProductVariant::query()->where('sku', 'TF-POT')->sole();
    }

    private function primary(Merchant $merchant): MerchantUser
    {
        return $merchant->users()->where('is_primary', true)->sole();
    }

    /** Every movement's balance follows the one before, and the last one is the quantity on file. */
    private function assertCardAddsUp(ProductVariant $variant): void
    {
        $balance = 0;
        foreach (StockMovement::query()->where('product_variant_id', $variant->id)->orderBy('id')->get() as $m) {
            $balance = $m->type === StockMovement::OPENING ? $m->qty : $balance + $m->qty;
            $this->assertSame($balance, $m->balance);
        }
        $this->assertSame($variant->fresh()->qty, $balance);
    }

    public function test_sales_and_cancellations_write_the_item_card(): void
    {
        $this->taxedMerchant();
        $pot = $this->pot();
        $this->assertSame([[StockMovement::OPENING, 10, 10]], StockMovement::query()->where('product_variant_id', $pot->id)->get()->map(fn ($m) => [$m->type, $m->qty, $m->balance])->all());

        $part = $this->placeOrder(['TF-POT' => 2])->merchantOrders->sole();
        $this->move($part, S::Cancelled, 'نفدت الكمية');

        $lines = StockMovement::query()->where('product_variant_id', $pot->id)->orderBy('id')->get();
        $this->assertSame([[StockMovement::SALE, -2, 8], [StockMovement::CANCEL, 2, 10]], $lines->slice(1)->map(fn ($m) => [$m->type, $m->qty, $m->balance])->values()->all());
        $this->assertSame([$part->id, $part->id], $lines->slice(1)->pluck('merchant_order_id')->values()->all());
        $this->assertCardAddsUp($pot);
    }

    public function test_the_admin_writes_stock_in_and_out_and_never_below_zero(): void
    {
        $this->taxedMerchant();
        $pot = $this->pot();
        $this->admin();

        $this->get(route('admin.stock', $pot))->assertOk()->assertSee(__('stock.opening_line'))->assertSee('TF-POT');
        Livewire::test(AdminCard::class, ['variant' => $pot])
            ->set('type', StockMovement::OUT)->set('qty', '11')->set('reason', 'تالف')->call('save')
            ->assertHasErrors(['qty'])->assertSee(__('stock.short', ['qty' => 10]))
            ->set('qty', '٣')->call('save')->assertHasNoErrors()
            ->set('type', StockMovement::IN)->set('qty', '20')->set('reason', 'بضاعة جديدة من المورد')->call('save')->assertHasNoErrors()
            ->assertSee('بضاعة جديدة من المورد (المدير، الإدارة)');

        $this->assertSame(27, $pot->fresh()->qty);
        $this->assertSame(['stock.out', 'stock.in'], AdminLog::query()->where('action', 'like', 'stock.%')->orderBy('id')->pluck('action')->all());
        $this->assertCardAddsUp($pot);

        // A deleted variant keeps its card, and nothing more is written on it.
        $pot->delete();
        Livewire::test(AdminCard::class, ['variant' => $pot])->assertSee(__('stock.deleted'))->assertDontSee(__('stock.add.title'));
    }

    public function test_forms_and_uploads_leave_a_kept_variants_quantity(): void
    {
        $this->admin();
        $product = Product::query()->whereHas('variants', fn ($q) => $q->where('sku', 'TF-001'))->sole();
        $variant = $product->variants()->sole();
        $before = $variant->qty;

        // The form, a merchant's approved edit and the Excel upload all save through ProductData::apply().
        $data = ProductData::from($product);
        $data['variants'][0]['qty'] = 999;
        $data['variants'][] = ['id' => null, 'sku' => 'TF-NEW', 'values' => [], 'price' => '10.000', 'compare_at_price' => null, 'qty' => 7];
        $data['has_variants'] = false;
        DB::transaction(fn () => ProductData::apply($product, $data));
        $this->assertSame($before, $variant->fresh()->qty);
        $this->assertSame([], ProductData::diff(ProductData::from($product->fresh()), array_replace_recursive(ProductData::from($product->fresh()), ['variants' => [0 => ['qty' => 1]]])), 'a kept quantity is no change');

        $new = ProductVariant::query()->where('sku', 'TF-NEW')->sole();
        $this->assertSame([[StockMovement::OPENING, 7]], $new->movements()->get()->map(fn ($m) => [$m->type, $m->balance])->all());
        $this->assertSame(Admin::query()->value('id'), $new->movements()->value('admin_id'));

        // The form shows the quantity read only, with the item card next to it.
        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->assertSee(route('admin.stock', $variant))->assertSee(__('stock.form_note'));
    }

    public function test_a_merchant_asks_for_stock_and_the_admin_decides(): void
    {
        $merchant = $this->taxedMerchant();
        $pot = $this->pot();
        $user = $this->primary($merchant);
        $admin = Admin::createPrimary(['email' => 'boss@example.test', 'name' => 'المدير', 'password' => 'secret123']);

        $this->actingAs($user, 'merchant');
        $this->get(route('merchant.stock', $pot))->assertOk()->assertSee(__('stock.add.request_title'));
        $card = Livewire::test(MerchantCard::class, ['variant' => $pot])
            ->set('type', StockMovement::OUT)->set('qty', '50')->set('reason', 'تالف')->call('send')->assertHasErrors(['qty'])
            ->set('type', StockMovement::IN)->set('qty', '5')->set('reason', 'بضاعة جديدة')->call('send')->assertHasNoErrors()
            ->set('type', StockMovement::OUT)->set('qty', '4')->set('reason', 'عينات')->call('send')->assertHasNoErrors();
        $card->assertSee(__('stock.requests.statuses.pending'));
        $this->assertSame(10, $pot->fresh()->qty, 'nothing changes before the admin decides');
        [$in, $out] = StockRequest::query()->orderBy('id')->get()->all();

        $this->admin();
        $this->assertSame(2, Inbox::of($admin)->count());
        $this->get(route('admin.stock-requests'))->assertOk()->assertSee('بيت القدور')->assertSee('بضاعة جديدة');
        Livewire::test(StockRequests::class)->call('approve', $in->id)->assertDispatched('toast', message: __('stock.requests.approved'));
        $this->assertSame(15, $pot->fresh()->qty);
        $line = $in->fresh()->movement;
        $this->assertSame([StockRequest::APPROVED, StockMovement::IN, 5, $user->id, $admin->id], [$in->fresh()->status, $line->type, $line->qty, $line->merchant_user_id, $line->admin_id]);

        // Sales took most of it before the stock out was approved: it waits, and is rejected.
        $this->placeOrder(['TF-POT' => 12]);
        $this->admin();
        Livewire::test(StockRequests::class)->call('approve', $out->id)->assertDispatched('toast', message: __('stock.short', ['qty' => 3]));
        $this->assertSame(StockRequest::PENDING, $out->fresh()->status);
        Livewire::test(StockRequests::class)->call('startReject', $out->id)->set('reason', 'لا')->call('reject')->assertHasErrors(['reason'])
            ->set('reason', 'الكمية بيعت قبل الموافقة')->call('reject')->assertHasNoErrors();
        $this->assertSame([StockRequest::REJECTED, 'الكمية بيعت قبل الموافقة'], [$out->fresh()->status, $out->fresh()->reject_reason]);
        $this->assertSame(['notifications.merchant.stock_rejected', 'notifications.merchant.stock_approved'],
            Inbox::of($user)->get()->pluck('data.key')->filter(fn ($k) => str_contains($k, 'stock_'))->values()->all(), 'the merchant hears of both decisions');
        $this->assertCardAddsUp($pot);
    }

    public function test_a_merchant_never_opens_another_stores_card(): void
    {
        $merchant = $this->taxedMerchant();
        $owners = ProductVariant::query()->where('sku', 'TF-001')->sole();
        $this->actingAs($this->primary($merchant), 'merchant');

        $this->get(route('merchant.stock', $owners))->assertNotFound();
        $this->get(route('merchant.stock.export', $owners))->assertNotFound();
        $this->get(route('admin.stock', $owners))->assertRedirect();
    }

    public function test_the_ledger_counts_on_delivery_and_reverses_a_return(): void
    {
        // Cash on delivery, shipping to the merchant: each pot owes the 10% commission, 14.900 (D-280).
        $merchant = $this->taxedMerchant(qty: 20);
        $at = fn (string $day) => $this->travelTo(Carbon::parse($day.' 10:00:00', 'UTC'));

        $at('2026-11-20');
        $this->deliver($this->placeOrder(['TF-POT' => 1])->merchantOrders->sole());
        $at('2026-12-03');
        $this->deliver($b = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole());
        $at('2026-12-05');
        $payout = new MerchantPayout(['direction' => MerchantPayout::FROM_MERCHANT, 'amount' => '29.800', 'paid_on' => '2026-12-05', 'reference' => '7781']);
        $payout->merchant()->associate($merchant);
        $payout->save();
        $at('2026-12-09');
        $this->deliver($c = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole());
        $at('2026-12-11');
        $this->move($c, S::Returned, 'تالف عند الاستلام');

        $s = Payouts::statement($merchant, SalesReport::day('2026-12-01'), SalesReport::day('2026-12-31'));
        $this->assertSame('-14.900', $s['opening']);
        $this->assertSame([
            ['2026-12-03', Payouts::DELIVERY, '14.900', null, '-29.800'],
            ['2026-12-05', MerchantPayout::FROM_MERCHANT, null, '29.800', '0.000'],
            ['2026-12-09', Payouts::DELIVERY, '14.900', null, '-14.900'],
            ['2026-12-11', Payouts::RETURN, null, '14.900', '0.000'],
        ], array_map(fn ($r) => [$r['date'], $r['kind'], $r['debit'], $r['credit'], $r['balance']], $s['rows']));
        $this->assertSame(['29.800', '44.700', '0.000', '0.000'], [$s['debit'], $s['credit'], $s['closing'], $s['balance']]);
        $this->assertSame('توصيل طلب '.$b->order->number.'، عمولة 14.90', Payouts::details($s['rows'][0], true));
        $this->assertSame('استلام منك (مرجع 7781)', Payouts::details($s['rows'][1], true));

        $this->actingAs($this->primary($merchant), 'merchant');
        $this->get(route('merchant.payouts', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()
            ->assertSee(__('payments.payouts.opening_line'))->assertSee('مرتجع طلب '.$c->order->number)->assertSee(__('payments.payouts.columns.debit_you'));
    }

    public function test_the_sales_reports_count_each_figure_on_its_own_day(): void
    {
        $merchant = $this->taxedMerchant();
        $this->travelTo(Carbon::parse('2026-12-10 10:00:00', 'UTC'));
        $cancelled = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        $kept = $this->placeOrder(['TF-POT' => 2])->merchantOrders->sole();
        $returned = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole();
        // Confirmed first: a shipment cancelled before the store confirms it never reached the merchant (D-412).
        $this->confirm($cancelled);
        $this->move($cancelled, S::Cancelled, 'طلب المشتري');
        $this->deliver($kept);
        $this->deliver($returned);
        $this->move($returned, S::Returned, 'مقاس خطأ');

        [$from, $to] = [SalesReport::day('2026-12-01'), SalesReport::day('2026-12-31')];
        $row = SalesReport::build($from, $to, 'merchant', $merchant->id)['rows'][0];
        $this->assertSame([3, 1, 2, 1, 1, '33.3', '50.0', '447.000'], [$row['count'], $row['cancelled'], $row['delivered'], $row['returned'], $row['cancelled_of_count'], $row['cancel_rate'], $row['return_rate'], $row['subtotal']]);
        $this->assertSame([$cancelled->fresh()->total, $returned->fresh()->total], [$row['cancelled_amount'], $row['returned_amount']]);

        $days = SalesReport::build($from, $to, 'day', $merchant->id)['rows'];
        $this->assertSame(['2026-12-10'], array_column($days, 'key'));

        $products = SalesReport::products($from, $to, $merchant->id);
        // The amount is before tax, like the sales of the other views (D-291): 3 × 149.00, not 3 × 169.86.
        $this->assertSame([['TF-POT', 3, '447.000', 1, 1]], array_map(fn ($r) => [$r['sku'], $r['sold'], $r['amount'], $r['cancelled'], $r['returned']], $products));

        // The merchant's tables have no store column, and only its own rows.
        foreach (Tables::VIEWS as $view) {
            $table = Tables::sales($view, 'day', $from, $to, $merchant->id, true);
            $this->assertNotContains(__('panel.report.merchant'), $table['headings']);
            $this->assertNotContains(__('stock.merchant'), $table['headings']);
        }
        $admin = Tables::sales('merchants', 'day', $from, $to, null, false);
        $this->assertSame([__('panel.report.merchant'), 'بيت القدور'], [$admin['headings'][0], $admin['rows'][0][0]['v']]);
        $this->assertSame(__('panel.report.sum'), $admin['foot'][0]['v']);

        $this->actingAs($this->primary($merchant), 'merchant');
        foreach (Tables::VIEWS as $view) {
            $this->get(route('merchant.reports', ['view' => $view, 'from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk()->assertSee($view === 'products' ? 'TF-POT' : '447.00');
        }
    }

    public function test_low_stock_follows_the_threshold_in_the_settings(): void
    {
        $merchant = $this->taxedMerchant(qty: 2);
        $this->admin();
        $this->assertSame(LowStock::DEFAULT, LowStock::threshold());
        $this->assertSame([['TF-POT', __('stock.low.low')]], array_map(fn ($r) => [$r[2]['v'], $r[4]['v']], Tables::lowStock($merchant->id, true)['rows']));

        Livewire::test(Settings::class)->set('low_stock_threshold', '1')->call('save')->assertHasNoErrors();
        $this->assertSame(1, LowStock::threshold());
        $this->assertSame([], Tables::lowStock($merchant->id, true)['rows']);
        $this->assertTrue(AdminLog::query()->where('action', 'settings.update')->exists());

        $this->placeOrder(['TF-POT' => 2]);
        $this->assertSame([$merchant->id => ['out' => 1, 'low' => 0]], array_intersect_key(LowStock::counts(), [$merchant->id => true]));
        $this->admin();
        $this->get(route('admin.low-stock', ['merchant' => $merchant->id]))->assertOk()->assertSee('TF-POT')->assertSee(__('stock.low.out'));
        Livewire::test(Settings::class)->set('low_stock_threshold', '1001')->call('save')->assertHasErrors(['low_stock_threshold']);
    }

    public function test_every_table_downloads_as_excel(): void
    {
        $merchant = $this->taxedMerchant();
        $this->deliver($this->placeOrder(['TF-POT' => 1])->merchantOrders->sole());
        $this->admin();
        $day = now()->display()->toDateString();

        $read = function ($response) {
            $path = tempnam(sys_get_temp_dir(), 'xl');
            file_put_contents($path, $response->streamedContent());
            $sheet = IOFactory::load($path)->getActiveSheet();
            $rows = $sheet->toArray(null, false, false);
            $sheet->getParent()->disconnectWorksheets();
            unlink($path);

            return $rows;
        };

        $rows = $read($this->get(route('admin.reports.export', ['view' => 'products', 'from' => $day, 'to' => $day]))->assertOk()
            ->assertDownload('talabat-sales-products-'.$day.'-'.$day.'.xlsx'));
        $this->assertSame([__('stock.product'), __('stock.variant'), 'SKU', __('stock.merchant')], array_slice($rows[2], 0, 4));
        $this->assertSame(['قدر كبير', 'TF-POT', 'بيت القدور', 1], [$rows[3][0], $rows[3][2], $rows[3][3], $rows[3][4]]);

        $rows = $read($this->get(route('admin.payouts.export', ['merchant' => $merchant->id, 'from' => $day, 'to' => $day]))->assertOk());
        $this->assertSame([__('payments.payouts.opening_line'), 14.9], [$rows[3][1], $rows[4][2]]);
        $this->get(route('admin.stock.export', $this->pot()))->assertOk();
        $this->get(route('admin.low-stock.export'))->assertOk();

        $this->actingAs($this->primary($merchant), 'merchant');
        $rows = $read($this->get(route('merchant.reports.export', ['view' => 'merchants', 'from' => $day, 'to' => $day]))->assertOk());
        $this->assertNotContains(__('panel.report.merchant'), $rows[2]);
        $this->assertCount(4, $rows, 'title, a blank row, the headings and the store\'s one row');
        $this->get(route('merchant.payouts.export'))->assertOk();
        $this->get(route('merchant.stock.export', $this->pot()))->assertOk();
    }
}
