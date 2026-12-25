<?php

namespace Tests\Feature;

use App\Admin\EraseCustomer;
use App\Admin\ProductReview;
use App\Enums\AdminPermission;
use App\Livewire\Admin\StockAlerts as Screen;
use App\Livewire\BackInStock;
use App\Mail\StoreMessage;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Models\StockMovement;
use App\Notifications\Inbox;
use App\Stock\Stock;
use App\Stock\StockAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** "Tell me when it is back" (docs/15-pre-launch.md, part 48, D-533). */
class StockAlertsTest extends TestCase
{
    use MakesOrders;

    private function buyer(string $email = 'sara@example.test'): Customer
    {
        return Customer::query()->forceCreate(['email' => $email, 'google_id' => 'g-'.$email, 'name' => 'سارة']);
    }

    private function boss(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    /** A product with one variant, sold out. */
    private function soldOut(): ProductVariant
    {
        $product = Product::query()->visible()->where('has_variants', false)->orderBy('id')->firstOrFail();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['qty' => 0])->save();
        $this->app->forgetScopedInstances();

        return $variant->load('product');
    }

    private function restock(ProductVariant $variant, int $qty = 3): void
    {
        DB::transaction(fn () => Stock::move($variant->id, StockMovement::IN, $qty, reason: 'وصلت'));
        $this->app->forgetScopedInstances();
    }

    public function test_a_sold_out_product_has_the_button_in_place_of_the_cart_button(): void
    {
        $variant = $this->soldOut();
        $url = '/products/'.$variant->product_id;

        $this->get($url)->assertOk()->assertSeeLivewire(BackInStock::class)->assertDontSee('class="buyrow-in"', false)
            ->assertSee('أبلغني عند توفره')->assertSee('غير متوفر حالياً');
        $this->get('/products')->assertSee('href="'.url($url).'#notify"', false)->assertSee('أبلغني عند توفر '.$variant->product->name);

        $this->restock($variant);
        $this->get($url)->assertSee('class="buyrow-in"', false)->assertDontSeeLivewire(BackInStock::class);
        $this->get('/products')->assertDontSee('href="'.url($url).'#notify"', false);
    }

    public function test_a_product_with_one_choice_sold_out_has_both(): void
    {
        $product = $this->soldOut()->product;
        $product->update(['has_variants' => true]);
        $color = $product->options()->create(['name' => 'اللون', 'position' => 0]);
        [$red, $blue] = [$color->values()->create(['value' => 'أحمر', 'position' => 0]), $color->values()->create(['value' => 'أزرق', 'position' => 1])];
        $product->variants()->delete();
        $in = $product->variants()->create(['sku' => 'SA-R', 'price' => '149.00', 'qty' => 3, 'option_value1_id' => $red->id]);
        $out = $product->variants()->create(['sku' => 'SA-B', 'price' => '199.00', 'qty' => 0, 'option_value1_id' => $blue->id]);
        $this->app->forgetScopedInstances();

        $this->get('/products/'.$product->id)->assertOk()->assertSee('class="buyrow-in"', false)->assertSeeLivewire(BackInStock::class)
            // The one that ran out can still be picked.
            ->assertSee('x-bind:disabled="! made(0, '.$blue->id.')"', false);
        Livewire::test(BackInStock::class, ['sku' => $in->sku])->set('phone', '01012345678')->call('ask', $out->sku)->assertHasNoErrors()->assertSet('asked', [$out->sku]);
        $this->assertSame([$out->id], StockAlert::query()->pluck('product_variant_id')->all());
        $this->assertSame(url('/products/'.$product->id).'?sku=SA-B', StockAlerts::url($out));
        $this->assertSame($product->name.' (أزرق)', StockAlerts::name($out));
    }

    public function test_a_guest_leaves_a_mobile_number_once(): void
    {
        $variant = $this->soldOut();
        $box = fn () => Livewire::test(BackInStock::class, ['sku' => $variant->sku]);

        $box()->set('phone', '12345')->call('ask')->assertHasErrors('phone');
        $this->assertSame(0, StockAlert::query()->count());

        $box()->set('phone', '٠١٠ ١٢٣٤ ٥٦٧٨')->call('ask')->assertHasNoErrors()->assertSee('سجّلنا رقمك.');
        $box()->set('phone', '+20 10 1234 5678')->call('ask')->assertHasNoErrors();
        $this->assertSame(['01012345678'], StockAlert::query()->pluck('phone')->all());
    }

    public function test_one_address_leaves_ten_numbers_an_hour_at_most(): void
    {
        $variant = $this->soldOut();
        for ($i = 0; $i < BackInStock::MAX; $i++) {
            Livewire::test(BackInStock::class, ['sku' => $variant->sku])->set('phone', '0101234560'.$i)->call('ask')->assertHasNoErrors();
        }
        Livewire::test(BackInStock::class, ['sku' => $variant->sku])->set('phone', '01012345699')->call('ask')->assertHasErrors('phone');
        $this->assertSame(BackInStock::MAX, StockAlert::query()->count());
    }

    public function test_nothing_is_kept_for_a_product_in_stock_or_unknown(): void
    {
        $variant = $this->soldOut();
        $box = Livewire::test(BackInStock::class, ['sku' => $variant->sku])->set('phone', '01012345678');
        $box->call('ask', 'NO-SUCH')->assertDispatched('toast', message: 'غير متاح');
        $this->restock($variant);
        $box->call('ask')->assertDispatched('toast', message: 'المنتج متوفر الآن. حدّث الصفحة لتضيفه إلى السلة.');
        $this->assertSame(0, StockAlert::query()->count());
    }

    public function test_a_signed_in_buyer_asks_in_one_click_and_is_emailed_when_it_is_back(): void
    {
        Mail::fake();
        $variant = $this->soldOut();
        $buyer = $this->buyer();
        $this->actingAs($buyer, 'customer');

        $this->get('/products/'.$variant->product_id)->assertSee('sara@example.test')->assertDontSee('id="bis-phone"', false);
        Livewire::test(BackInStock::class, ['sku' => $variant->sku])->call('ask')->assertHasNoErrors()->assertSee('سجّلنا طلبك.');
        // Remembered on the next visit.
        Livewire::test(BackInStock::class, ['sku' => $variant->sku])->assertSet('asked', [$variant->sku]);
        Mail::assertNothingQueued();

        $this->restock($variant);
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('sara@example.test')
            && $m->title === 'عاد إلى المتجر: '.$variant->product->name && $m->url === url('/products/'.$variant->product_id));
        $row = Inbox::of($buyer)->sole();
        $this->assertSame('عاد إلى المتجر: '.$variant->product->name, Inbox::text($row));
        $this->assertSame('/products/'.$variant->product_id, $row->data['url']);
        $this->assertSame(0, StockAlert::query()->count());

        // Told once: more stock, or selling out and coming back, sends nothing.
        $this->restock($variant);
        DB::transaction(fn () => Stock::move($variant->id, StockMovement::OUT, -6, reason: 'جرد'));
        $this->restock($variant);
        Mail::assertQueuedCount(1);
    }

    public function test_the_store_hears_of_the_numbers_and_writes_to_them_from_the_list(): void
    {
        Mail::fake();
        $boss = $this->boss();
        $variant = $this->soldOut();
        StockAlerts::ask($variant->id, null, '01012345678');
        StockAlerts::ask($variant->id, null, '01112345678');

        $this->get('/admin/stock-alerts')->assertOk()->assertSee('تنبيهات التوفر')->assertSee('01012345678')->assertDontSee('wa.me');

        $this->restock($variant);
        Mail::assertNothingQueued();
        $this->assertSame('عاد '.$variant->product->name.' إلى المخزون، وينتظره مشترون تركوا أرقامهم: 2', Inbox::text(Inbox::of($boss)->sole()));
        $text = rawurlencode('مرحباً، معك متجر طلبات فريدة. المنتج الذي طلبت أن نبلغك عند توفره متوفر الآن: '.$variant->product->name."\n".url('/products/'.$variant->product_id));
        $this->get('/admin/stock-alerts')->assertSee('https://wa.me/201012345678?text='.$text, false);

        $id = StockAlert::query()->where('phone', '01012345678')->value('id');
        Livewire::test(Screen::class)->call('done', $id)->assertDispatched('toast', message: 'أُزيل من القائمة');
        $this->assertSame(['01112345678'], StockAlert::query()->pluck('phone')->all());
        $log = AdminLog::query()->where('action', 'stock_alert.done')->sole();
        $this->assertSame($variant->product_id, (int) $log->subject_id);
        $this->assertStringNotContainsString('01012345678', $log->toJson());
        Livewire::test(Screen::class)->call('done', $id)->assertDispatched('toast', message: __('admin.stale'));
    }

    public function test_a_hidden_product_waits_until_it_shows_again(): void
    {
        Mail::fake();
        $this->boss();
        // Another store's product: the owner's own are never suspended.
        $variant = $this->taxedMerchant(qty: 0)->products()->firstOrFail()->variants()->with('product')->firstOrFail();
        StockAlerts::ask($variant->id, $this->buyer()->id);
        ProductReview::suspend($variant->product, 'صور ناقصة');
        $this->restock($variant);
        Mail::assertNotQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('sara@example.test'));
        $this->get('/admin/stock-alerts')->assertSee('لا يظهر في المتجر');

        ProductReview::reactivate($variant->product->fresh());
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('sara@example.test'));
        $this->assertSame(0, StockAlert::query()->count());
    }

    public function test_the_nightly_run_catches_what_the_day_missed(): void
    {
        Mail::fake();
        $variant = $this->soldOut();
        StockAlerts::ask($variant->id, $this->buyer()->id);
        StockAlerts::ask($variant->id, null, '01012345678');
        ProductVariant::query()->whereKey($variant->id)->update(['qty' => 2]);

        $this->artisan('notifications:prune')->expectsOutputToContain('1 back-in-stock emails sent.')->assertSuccessful();
        Mail::assertQueuedCount(1);
        $this->assertSame(['01012345678'], StockAlert::query()->pluck('phone')->all());
    }

    public function test_only_staff_who_may_see_buyers_open_the_list(): void
    {
        $this->boss();
        $staff = Admin::query()->forceCreate(['name' => 'أحمد', 'email' => 'a@example.test', 'password' => 'secret123', 'is_primary' => false, 'permissions' => ['store']]);
        $this->assertFalse($staff->allows(AdminPermission::Customers));
        $this->actingAs($staff, 'admin');
        $this->get('/admin/stock-alerts')->assertDontSee('مشترون طلبوا إبلاغهم');
    }

    public function test_erasing_a_buyer_erases_what_they_wait_for(): void
    {
        $this->boss();
        $variant = $this->soldOut();
        $buyer = $this->buyer();
        $buyer->forceFill(['phone' => '01012345678'])->save();
        StockAlerts::ask($variant->id, $buyer->id);
        StockAlerts::ask($variant->id, null, '01012345678');
        StockAlerts::ask($variant->id, null, '01199999999');

        EraseCustomer::run($buyer);
        $this->assertSame(['01199999999'], StockAlert::query()->pluck('phone')->all());
    }
}
