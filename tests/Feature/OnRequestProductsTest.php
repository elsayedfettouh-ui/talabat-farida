<?php

namespace Tests\Feature;

use App\Enums\SpecialRequestStatus as S;
use App\Livewire\Admin\ProductForm;
use App\Livewire\BackInStock;
use App\Livewire\RequestProduct;
use App\Livewire\SpecialRequestForm;
use App\Mail\StoreMessage;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\SpecialRequest;
use App\Models\StockMovement;
use App\Orders\FreeShipping;
use App\Orders\OrderAlerts;
use App\Orders\SpecialRequests;
use App\Stock\Stock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Store products sold on request when they run out (docs/15-pre-launch.md, part 58.7, D-551). */
class OnRequestProductsTest extends TestCase
{
    use MakesOrders;

    private function boss(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    /** A store product with one variant, sold out and on request. */
    private function onRequest(?string $days = null, int $qty = 0): ProductVariant
    {
        $product = Product::query()->visible()->where('has_variants', false)->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->firstOrFail();
        $product->forceFill(['on_request' => true, 'on_request_days' => $days])->save();
        $variant = $product->variants()->firstOrFail();
        $variant->forceFill(['price' => '4500.000', 'compare_at_price' => null, 'qty' => $qty])->save();
        $this->app->forgetScopedInstances();

        return $variant->load('product');
    }

    private function ask(ProductVariant $variant, array $values = []): Testable
    {
        $form = Livewire::test(RequestProduct::class, ['sku' => $variant->sku]);
        foreach ($values + ['name' => 'أحمد علي', 'phone' => '01012345678', 'city' => 'القاهرة'] as $key => $value) {
            $form->set($key, $value);
        }

        return $form;
    }

    public function test_it_sells_as_usual_until_it_runs_out_and_again_once_it_is_back(): void
    {
        $variant = $this->onRequest(qty: 1);
        $url = '/products/'.$variant->product_id;
        $this->get($url)->assertOk()->assertSee('class="buyrow-in"', false)->assertDontSeeLivewire(RequestProduct::class);
        $this->get('/products')->assertDontSee('href="'.url($url).'#request"', false);

        $variant->forceFill(['qty' => 0])->save();
        $this->app->forgetScopedInstances();
        $this->get($url)->assertOk()->assertSeeLivewire(RequestProduct::class)->assertDontSeeLivewire(BackInStock::class)->assertDontSee('class="buyrow-in"', false)
            ->assertSee('متاح حسب الطلب، ويصلك خلال 20 إلى 30 يوماً من دفع العربون')->assertDontSee('غير متوفر حالياً')
            ->assertSee('عربون 50% بعد تأكيد الطلب، والباقي عند الاستلام.')
            // It cannot go in the cart, so search engines are not told it is in stock.
            ->assertSee('https://schema.org/OutOfStock', false);
        $this->get('/products')->assertSee('href="'.url($url).'#request"', false)->assertSee('<span class="flag">حسب الطلب</span>', false)->assertSee('اطلب لي '.$variant->product->name);
        $this->get('/products?available=1')->assertDontSee('href="'.url($url).'#request"', false);
        $this->get('/en'.$url)->assertSee('Available on request, within 20 to 30 days of paying the deposit')->assertSee('Order it for me');

        DB::transaction(fn () => Stock::move($variant->id, StockMovement::IN, 2, reason: 'وصلت'));
        $this->app->forgetScopedInstances();
        $this->get($url)->assertSee('class="buyrow-in"', false)->assertDontSeeLivewire(RequestProduct::class);
    }

    public function test_a_product_without_the_box_stays_out_of_stock(): void
    {
        $variant = $this->onRequest();
        $variant->product->forceFill(['on_request' => false])->save();
        $this->app->forgetScopedInstances();

        $this->get('/products/'.$variant->product_id)->assertSeeLivewire(BackInStock::class)->assertDontSeeLivewire(RequestProduct::class)->assertSee('غير متوفر حالياً');
        $this->ask($variant)->call('send')->assertHasErrors('send');
        $this->assertSame(0, SpecialRequest::query()->count());
    }

    public function test_a_request_carries_the_price_the_deposit_and_the_time(): void
    {
        $this->boss();
        $variant = $this->onRequest('10 إلى 15 يوماً');
        Setting::write(OrderAlerts::KEY, 'info@example.test');
        Mail::fake();
        $this->ask($variant, ['qty' => '٢'])->call('send', $variant->sku)->assertHasNoErrors()->assertRedirect(route('request.show', SpecialRequest::query()->sole()->number));

        $request = SpecialRequest::query()->sole();
        $this->assertSame([$variant->product->name.' × 2', $variant->id, 2, '9000.000', '4500.000', 50, '10 إلى 15 يوماً', S::New],
            [$request->item, $request->product_variant_id, $request->qty, $request->price, $request->deposit, $request->deposit_percent, $request->days, $request->status]);
        // The store hears of it by email, like a request from the page (part 58.11, D-560).
        Mail::assertQueued(StoreMessage::class, 1);
        Mail::assertQueued(StoreMessage::class, fn (StoreMessage $m) => $m->hasTo('info@example.test')
            && $m->title === 'طلب خاص جديد رقم '.$request->number && array_slice($m->lines, 1) === ['المنتج: '.$variant->product->name.' × 2']);
        // Nothing left the stock, and no order was made.
        $this->assertSame(0, $variant->fresh()->qty);

        $message = SpecialRequests::message($request);
        foreach (['السعر 9000.00 ج.م', 'العربون 4500.00 ج.م (50%)', 'يصلك خلال 10 إلى 15 يوماً', 'هل تؤكد الطلب؟'] as $part) {
            $this->assertStringContainsString($part, $message);
        }
        $this->get('/request/'.$request->number)->assertOk()->assertSee('9000.00')->assertSee('يصلك خلال 10 إلى 15 يوماً')->assertSee('نؤكد لك السعر على واتساب قبل أن تدفع العربون.');
        $this->get('/admin/requests/'.$request->number)->assertOk()->assertSee('من منتجات المتجر')->assertSee(url('/products/'.$variant->product_id), false);

        // The time told to this buyer stays when the settings and the product change.
        $variant->product->forceFill(['on_request_days' => null])->save();
        Setting::write(SpecialRequests::DAYS, '40 يوماً');
        $this->assertStringContainsString('10 إلى 15 يوماً', SpecialRequests::message($request->fresh()));
    }

    public function test_the_price_includes_the_stores_tax_like_the_page(): void
    {
        Setting::write('tax_rate', '14.00');
        $variant = $this->onRequest();
        $variant->product->merchant->forceFill(['tax_enabled' => true])->save();
        $this->app->forgetScopedInstances();

        $this->get('/products/'.$variant->product_id)->assertSee('5130.00');
        $this->ask($variant)->call('send')->assertHasNoErrors();
        $this->assertSame(['5130.000', '2565.000'], [SpecialRequest::query()->sole()->price, SpecialRequest::query()->sole()->deposit]);
    }

    public function test_delivery_is_free_from_the_stores_amount_like_an_order(): void
    {
        $this->boss();
        $variant = $this->onRequest();
        $url = '/products/'.$variant->product_id;
        $this->get($url)->assertSee('خلال 20 إلى 30 يوماً من دفع العربون، ويُضاف سعر التوصيل إلى محافظتك.');

        // One piece is under the amount and two reach it.
        Setting::write(FreeShipping::KEY, '9000.000');
        $this->get($url)->assertSee('ويُضاف سعر التوصيل إلى محافظتك إذا كان الطلب أقل من 9000.00 ج.م.');
        $this->get('/en'.$url)->assertSee('Delivery to your governorate is added on orders under 9000.00 EGP.');
        $this->ask($variant)->call('send')->assertHasNoErrors();
        $this->ask($variant, ['qty' => '2'])->call('send')->assertHasNoErrors();
        [$one, $two] = SpecialRequest::query()->orderBy('id')->get()->all();
        $this->assertSame([false, true], [$one->free_delivery, $two->free_delivery]);

        $this->assertStringContainsString('السعر 4500.00 ج.م، ويُضاف التوصيل إلى القاهرة.', SpecialRequests::message($one));
        $this->assertStringContainsString('السعر 9000.00 ج.م، والتوصيل إلى القاهرة مجاني.', SpecialRequests::message($two));
        $this->get('/request/'.$one->number)->assertSee('يُضاف سعر التوصيل إلى محافظتك.')->assertDontSee('التوصيل مجاني.');
        $this->get('/request/'.$two->number)->assertSee('التوصيل مجاني.')->assertDontSee('يُضاف سعر التوصيل');
        $this->get('/admin/requests/'.$one->number)->assertSee('يُضاف حسب المحافظة');
        $this->get('/admin/requests/'.$two->number)->assertSee('<dt>التوصيل</dt><dd>مجاني</dd>', false);

        // One piece reaches it.
        Setting::write(FreeShipping::KEY, '4500.000');
        $this->get($url)->assertSee('خلال 20 إلى 30 يوماً من دفع العربون، والتوصيل مجاني.')->assertDontSee('يُضاف سعر التوصيل');

        // What was offered stays when the store ends the offer, until the price is saved again.
        Setting::write(FreeShipping::KEY, null);
        $two->forceFill(['status' => S::Arrived])->save();
        $this->assertStringContainsString('الباقي 4500.00 ج.م، والتوصيل إلى القاهرة مجاني. أرسل لنا العنوان', SpecialRequests::message($two->fresh()));
        $this->assertFalse($this->app->make(SpecialRequests::class)->quote($one, '20000.00')->free_delivery);
    }

    public function test_the_chosen_variant_is_the_one_requested(): void
    {
        $product = $this->onRequest()->product;
        $product->update(['has_variants' => true]);
        $color = $product->options()->create(['name' => 'اللون', 'position' => 0]);
        [$red, $blue] = [$color->values()->create(['value' => 'أحمر', 'position' => 0]), $color->values()->create(['value' => 'أزرق', 'position' => 1])];
        $product->variants()->delete();
        $in = $product->variants()->create(['sku' => 'OR-R', 'price' => '149.00', 'qty' => 3, 'option_value1_id' => $red->id]);
        $out = $product->variants()->create(['sku' => 'OR-B', 'price' => '199.00', 'qty' => 0, 'option_value1_id' => $blue->id]);
        $this->app->forgetScopedInstances();

        $this->get('/products/'.$product->id)->assertOk()->assertSee('class="buyrow-in"', false)->assertSeeLivewire(RequestProduct::class);
        $this->ask($in)->call('send', $in->sku)->assertHasErrors('send');
        $this->ask($in)->call('send', 'TF-002')->assertHasErrors('send');
        $this->ask($in)->call('send', $out->sku)->assertHasNoErrors();
        $request = SpecialRequest::query()->sole();
        $this->assertSame([$product->name.' (أزرق)', $out->id, '199.000'], [$request->item, $request->product_variant_id, $request->price]);
    }

    public function test_an_english_page_saves_the_request_in_arabic(): void
    {
        $variant = $this->onRequest();
        $variant->product->forceFill(['name_en' => 'Egg Mixer'])->save();
        $this->app->forgetScopedInstances();
        app()->setLocale('en');
        $this->ask($variant)->call('send')->assertHasNoErrors();
        app()->setLocale('ar');
        $this->assertSame([$variant->product->name, '20 إلى 30 يوماً'], [SpecialRequest::query()->sole()->item, SpecialRequest::query()->sole()->days]);
    }

    public function test_the_fields_are_checked_and_both_forms_share_one_limit(): void
    {
        $variant = $this->onRequest();
        $this->ask($variant, ['name' => 'أ', 'phone' => '12', 'city' => 'الرياض', 'qty' => '0'])->call('send')->assertHasErrors(['name', 'phone', 'city', 'qty']);
        $this->ask($variant, ['qty' => (string) (RequestProduct::MAX_QTY + 1)])->call('send')->assertHasErrors('qty')->assertSee('من 1 إلى 20');

        for ($i = 0; $i < RequestProduct::MAX; $i++) {
            $this->ask($variant)->call('send')->assertHasNoErrors();
        }
        $this->ask($variant)->call('send')->assertHasErrors('send');
        Livewire::test(SpecialRequestForm::class)->set('item', 'ماكينة قهوة')->set('name', 'أحمد علي')->set('phone', '01012345678')->set('city', 'القاهرة')->call('send')->assertHasErrors('send');
        $this->assertSame(RequestProduct::MAX, SpecialRequest::query()->count());
    }

    public function test_the_admin_turns_it_on_for_a_store_product(): void
    {
        $this->boss();
        $product = Product::query()->visible()->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->firstOrFail();
        $form = fn () => Livewire::test(ProductForm::class, ['product' => $product->fresh()]);

        $form()->assertSee('متاح حسب الطلب')->assertDontSee('مدة توفير هذا المنتج')->set('weight', '1')
            ->set('on_request', true)->assertSee('مدة توفير هذا المنتج')->set('on_request_days', ' ١٠ إلى ١٥  يوماً ')->call('save')->assertHasNoErrors();
        $this->assertSame([true, '10 إلى 15 يوماً'], [$product->fresh()->on_request, $product->fresh()->on_request_days]);
        $changes = AdminLog::query()->where('action', 'store_product.update')->latest('id')->firstOrFail()->changes;
        $this->assertSame(['لا', 'نعم'], $changes['متاح حسب الطلب']);

        $form()->assertSet('on_request', true)->set('on_request_days', '')->call('save')->assertHasNoErrors();
        $this->assertNull($product->fresh()->on_request_days);
        $form()->set('on_request', false)->call('save')->assertHasNoErrors();
        $this->assertFalse($product->fresh()->on_request);
    }

    public function test_a_merchants_product_never_sells_on_request(): void
    {
        Storage::fake('public');
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $this->boss();
        Livewire::test(ProductForm::class, ['product' => $product])->assertDontSee('متاح حسب الطلب')
            ->set('newPhotos', [UploadedFile::fake()->image('a.jpg', 300, 300)])->set('on_request', true)->call('save')->assertHasNoErrors();
        $this->assertFalse($product->fresh()->on_request);

        // Even with the box on in the table.
        $product->forceFill(['on_request' => true])->save();
        $product->variants()->update(['qty' => 0]);
        $this->app->forgetScopedInstances();
        $this->get('/products/'.$product->id)->assertOk()->assertSeeLivewire(BackInStock::class)->assertDontSeeLivewire(RequestProduct::class);

        $this->actingAs($merchant->users()->where('is_primary', true)->first(), 'merchant');
        Livewire::test(ProductForm::class, ['product' => $product->fresh(), 'forMerchant' => true])->assertDontSee('متاح حسب الطلب');
    }
}
