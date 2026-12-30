<?php

namespace Tests\Feature;

use App\Admin\OwnerStore;
use App\Admin\ProductData;
use App\Cart\Cart;
use App\Enums\ProductStatus;
use App\Livewire\Admin\ProductForm;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Shipping as AdminShipping;
use App\Livewire\CartPage;
use App\Livewire\Checkout;
use App\Livewire\Merchant\Shipping;
use App\Livewire\ShippingEstimate;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Governorate;
use App\Models\Merchant;
use App\Models\MerchantShippingRate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Orders\CartChanged;
use App\Orders\ChosenGovernorate;
use App\Orders\FreeShipping;
use App\Orders\ShippingRates;
use App\Payments\Payouts;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Shipping by weight and size with each merchant's own prices (docs/14-egypt.md, part 5.1, D-510 to D-512).
 * In the demo data Cairo and Giza are 50.00, TF-001 is the store's without tax, and TF-POT a merchant's with 14%.
 */
class ShippingWeightTest extends TestCase
{
    use MakesOrders;

    private function extra(string $fee = '10.000', string $governorate = 'القاهرة'): Governorate
    {
        $g = Governorate::query()->where('name', $governorate)->sole();
        $g->update(['extra_kg_fee' => $fee]);

        return $g;
    }

    private function weigh(string $sku, ?string $weight, ?int $length = null, ?int $width = null, ?int $height = null): Product
    {
        $product = ProductVariant::query()->where('sku', $sku)->sole()->product;
        $product->update(compact('weight', 'length', 'width', 'height'));

        return $product;
    }

    private function rate(Merchant $merchant, string $fee, string $extra = '0', bool $active = true, string $governorate = 'القاهرة', ?string $days = null): MerchantShippingRate
    {
        return $merchant->shippingRates()->updateOrCreate(
            ['governorate_id' => Governorate::query()->where('name', $governorate)->value('id')],
            ['shipping_fee' => $fee, 'extra_kg_fee' => $extra, 'is_active' => $active, 'delivery_days' => $days],
        );
    }

    private function boss(): Admin
    {
        $boss = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->flushSession();
        $this->actingAs($boss, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $boss;
    }

    /** Checkout filled in up to the review step. */
    private function checkout(string $city = 'القاهرة'): Testable
    {
        return Livewire::test(Checkout::class)
            ->set('name', 'سارة أحمد')->set('phone', '01051234567')->set('city', $city)
            ->set('area', 'الروضة')->set('address', 'شارع 12، مبنى 4')->call('next');
    }

    public function test_the_first_kilograms_have_one_price_and_each_one_after_adds_to_it(): void
    {
        $rate = ShippingRates::store($this->extra());
        foreach ([0 => 5000, 2000 => 5000, 5000 => 5000, 5001 => 6000, 6000 => 6000, 6001 => 7000, 8000 => 8000, 10000 => 10000] as $grams => $minor) {
            $this->assertSame($minor, $rate->forGrams($grams), $grams.' g');
        }
        Setting::write(ShippingRates::BASE_KG, '3');
        $this->assertSame(10000, ShippingRates::store($this->extra())->forGrams(8000));

        // The heavier of the scale and the size counts; without all three sides only the scale does.
        $this->assertSame(19200, ShippingRates::gramsOf('3.000', 60, 40, 40));
        $this->assertSame(25000, ShippingRates::gramsOf('25.000', 60, 40, 40));
        $this->assertSame(3000, ShippingRates::gramsOf('3.000', 60, 40, null));
        $this->assertSame(1, ShippingRates::gramsOf(null, 1, 1, 1));
        $this->assertSame(0, ShippingRates::gramsOf(null, null, null, null));
    }

    public function test_a_shipment_is_weighed_as_a_whole_from_the_product_page_to_the_order(): void
    {
        $this->extra();
        $this->weigh('TF-001', '2.000');
        $set = $this->weigh('TF-002', '8.000');
        session()->put(ChosenGovernorate::SESSION, 'القاهرة');
        $this->assertStringNotContainsString('merchantId', $this->followingRedirects()->get('/products/TF-002')->assertOk()->assertSee('80.00')->getContent(), 'D-036');
        Livewire::test(ShippingEstimate::class, ['productId' => $set->id])->assertSee('80.00 ج.م')->assertSee('السعر لقطعة واحدة');

        // 2 kg + 8 kg in one parcel: 50.00 + 5 × 10.00.
        app(Cart::class)->set('TF-001', 1);
        app(Cart::class)->set('TF-002', 1);
        Livewire::test(CartPage::class)->assertSee('100.00');

        $order = $this->placeOrder(['TF-001' => 1, 'TF-002' => 1], governorate: 'القاهرة');
        $part = $order->merchantOrders()->sole();
        $this->assertSame(['100.000', '100.000', '10.000'], [$order->shipping_total, $part->shipping_fee, $part->shipping_weight]);

        // Two of the set: 16 kg.
        $this->assertSame('160.000', $this->placeOrder(['TF-002' => 2], governorate: 'القاهرة')->shipping_total);
        // A product without a weight pays the first price, as before.
        $this->weigh('TF-001', null);
        $plain = $this->placeOrder(['TF-001' => 3], governorate: 'القاهرة')->merchantOrders()->sole();
        $this->assertSame(['50.000', null], [$plain->shipping_fee, $plain->shipping_weight]);
    }

    public function test_a_big_light_product_ships_by_its_size(): void
    {
        $this->extra();
        $this->weigh('TF-001', '3.000', 60, 40, 40);

        // 19.2 kg: 14.2 above the first five, counted as 15.
        $this->assertSame('200.000', $this->placeOrder(['TF-001' => 1], governorate: 'القاهرة')->shipping_total);
    }

    public function test_a_merchant_price_is_used_for_its_products_only_with_its_tax(): void
    {
        $merchant = $this->taxedMerchant();
        $this->extra();
        $this->weigh('TF-001', '1.000');
        $pot = $this->weigh('TF-POT', '7.000');
        $this->rate($merchant, '30.000', '5.000', days: 'يوم واحد');

        // 30.00 + 2 × 5.00 = 40.00, and 14% of it.
        session()->put(ChosenGovernorate::SESSION, 'القاهرة');
        Livewire::test(ShippingEstimate::class, ['taxed' => true, 'productId' => $pot->id])->assertSee('45.60 ج.م')->assertSee('والتوصيل خلال يوم واحد');
        $order = $this->placeOrder(['TF-001' => 1, 'TF-POT' => 1], governorate: 'القاهرة');
        $this->assertEqualsCanonicalizing(['50.000', '40.000'], $order->merchantOrders()->pluck('shipping_fee')->all());
        $this->assertSame('5.600', $order->merchantOrders()->where('merchant_id', $merchant->id)->sole()->shipping_tax);

        // Its other governorates stay on the store's price.
        $this->assertSame('50.000', $this->placeOrder(['TF-POT' => 1], governorate: 'الجيزة')->shipping_total);
        $this->get('/shipping')->assertOk()->assertSee(__('store.info.shipping_own'))->assertSee('كل كيلوجرام زيادة');
    }

    /** The shipping company charges by the real weight, so the page promises nothing about size (D-558). */
    public function test_the_shipping_page_does_not_say_a_product_is_charged_by_its_size(): void
    {
        Governorate::query()->where('name', 'القاهرة')->update(['extra_kg_fee' => '7.000']);

        $this->get('/shipping')->assertOk()->assertSee('سعر الشحن يغطي أول 5 كجم من الشحنة.')->assertDontSee('حسب حجمه');
        $this->get('/en/shipping')->assertOk()->assertSee('covers the first 5 kg of the shipment.')->assertDontSee('by its size');
    }

    public function test_the_shipping_page_says_nothing_new_until_weights_or_merchant_prices_are_used(): void
    {
        $this->get('/shipping')->assertOk()->assertDontSee(__('store.info.shipping_own'))->assertDontSee('كل كيلوجرام زيادة');
    }

    public function test_a_merchant_that_does_not_deliver_there_stops_the_order_with_a_reason(): void
    {
        $merchant = $this->taxedMerchant();
        $this->rate($merchant, '30.000', active: false);
        session()->put(ChosenGovernorate::SESSION, 'القاهرة');
        Livewire::test(ShippingEstimate::class, ['productId' => $merchant->products()->sole()->id])
            ->assertSee('هذا المنتج لا يُوصَّل إلى القاهرة.')->assertDontSee('الشحن إلى القاهرة');

        app(Cart::class)->set('TF-001', 1);
        app(Cart::class)->set('TF-POT', 1);
        $message = __('store.cart.undelivered', ['name' => 'القاهرة', 'products' => 'قدر كبير']);
        Livewire::test(CartPage::class)->assertSee($message);
        $this->checkout()->assertSet('step', 1)->assertHasErrors('city')->assertSee($message);
        // Another governorate goes on.
        $this->checkout('الجيزة')->assertSet('step', 2)->assertDontSee($message);

        // Even when free shipping hides the price.
        Setting::write(FreeShipping::KEY, '1.000');
        $this->checkout()->assertSet('step', 1)->assertHasErrors('city');
        $this->expectException(CartChanged::class);
        $this->placeOrder(['TF-POT' => 1], governorate: 'القاهرة');
    }

    public function test_a_price_or_a_closed_governorate_after_the_review_is_never_a_surprise(): void
    {
        $merchant = $this->taxedMerchant();
        $rate = $this->rate($merchant, '30.000');
        app(Cart::class)->set('TF-POT', 1);
        $review = $this->checkout()->call('next')->assertSet('step', 3)->set('terms', true);

        $rate->update(['shipping_fee' => '90.000']);
        $review->call('confirm')->assertRedirect(url('/cart'));
        $this->assertSame(0, Order::query()->count());

        $review = $this->checkout()->call('next')->assertSet('step', 3)->set('terms', true);
        $rate->update(['is_active' => false]);
        $review->call('confirm')->assertSet('step', 1)->assertHasErrors('city');
        $this->assertSame(0, Order::query()->count());

        $rate->update(['is_active' => true]);
        $this->checkout()->call('next')->set('terms', true)->call('confirm')->assertRedirect(url('/checkout/done'));
        $this->assertSame('90.000', Order::query()->sole()->shipping_total);
    }

    public function test_the_limit_holds_when_typed_and_when_lowered_later(): void
    {
        $merchant = $this->taxedMerchant();
        Setting::write(ShippingRates::MAX_FEE, '80.000');
        Setting::write(ShippingRates::MAX_EXTRA_KG, '10.000');
        $cairo = Governorate::query()->where('name', 'القاهرة')->value('id');
        $this->actingAs($merchant->users()->sole(), 'merchant');

        Livewire::test(Shipping::class)->assertSee('الحد الأعلى لسعر الشحن: 80.00 ج.م')
            ->call('edit', $cairo)->set('shipping_fee', '80.01')->set('extra_kg_fee', '11')->call('save')
            ->assertHasErrors(['shipping_fee', 'extra_kg_fee'])->assertSee('الحد الأعلى 80.00 ج.م.')
            ->set('shipping_fee', '٨٠')->set('extra_kg_fee', '10')->call('save')->assertHasNoErrors();
        $this->assertSame('80.000', $merchant->shippingRates()->sole()->shipping_fee);

        // Lowered by the super admin: the buyer pays the limit at once, and so does the store for a free shipment.
        Setting::write(ShippingRates::MAX_FEE, '60.000');
        $this->assertSame('60.000', $this->placeOrder(['TF-POT' => 1], governorate: 'القاهرة')->shipping_total);
        Livewire::test(Shipping::class)->assertSee('60.00');
        Setting::write(FreeShipping::KEY, '100.000');
        $free = $this->placeOrder(['TF-POT' => 1], governorate: 'القاهرة')->merchantOrders()->sole();
        $this->assertSame(['0.000', '60.000'], [$free->shipping_fee, $free->shipping_waived]);
        $free->forceFill(['status' => 'delivered', 'confirmed_at' => now(), 'delivered_at' => now()])->save();
        $credit = collect(Payouts::statement($merchant)['rows'])->firstWhere('kind', Payouts::FREE_SHIPPING);
        $this->assertSame('60.000', $credit['credit']);
    }

    public function test_the_merchant_screen_shows_the_store_prices_until_its_own_and_goes_back(): void
    {
        $merchant = $this->taxedMerchant();
        $this->extra();
        $cairo = Governorate::query()->where('name', 'القاهرة')->value('id');
        $closed = Governorate::query()->where('name', 'الأقصر')->value('id');
        $user = $merchant->users()->sole();
        $this->actingAs($user, 'merchant')->get('/merchant/shipping')->assertOk()->assertSee('سعر المتجر')->assertDontSee('الأقصر')->assertSee('أول 5 كجم');

        $screen = Livewire::test(Shipping::class)->call('edit', $cairo)
            ->assertSet('shipping_fee', '50.00')->assertSet('extra_kg_fee', '10.00')->assertSet('is_active', true)
            ->set('shipping_fee', '')->call('save')->assertHasErrors('shipping_fee')
            ->set('shipping_fee', '35')->set('extra_kg_fee', '4.5')->set('delivery_days', 'يومان')->call('save')->assertHasNoErrors()
            ->assertSee('سعرك')->assertSee('35.00')->assertSee('يومان');
        $this->assertSame(['35.000', '4.500', 'يومان', true], array_values($merchant->shippingRates()->sole()->only(['shipping_fee', 'extra_kg_fee', 'delivery_days', 'is_active'])));
        $this->assertSame('50.000', Governorate::query()->find($cairo)->shipping_fee, 'The store keeps its price.');

        // The admin sees them in the merchant's page.
        $this->boss();
        $this->get('/admin/merchants/'.$merchant->id)->assertOk()->assertSee('35.00')->assertSee('باقي المحافظات بسعر المتجر.');

        $this->actingAs($user, 'merchant');
        $screen->call('useStore', $cairo)->assertDontSee('سعرك');
        $this->assertSame(0, $merchant->shippingRates()->count());
        Livewire::test(Shipping::class)->call('edit', $closed)->assertNotFound();
    }

    public function test_the_merchant_screen_needs_the_store_permission_and_touches_its_own_rows_only(): void
    {
        $merchant = $this->taxedMerchant();
        $other = new Merchant(['trade_name' => 'تاجر آخر', 'contact_name' => 'س', 'phone' => '01044444444', 'email' => 'other@example.test']);
        $other->forceFill(['status' => 'approved'])->save();
        $theirs = $this->rate($other, '20.000');
        $cairo = $theirs->governorate_id;

        $staff = $merchant->users()->create(['name' => 'فهد', 'email' => 'staff@example.test', 'phone' => '01059999999', 'password' => 'secret123', 'permissions' => ['products']]);
        $this->actingAs($staff, 'merchant');
        Livewire::test(Shipping::class)->assertForbidden();
        $this->get('/merchant')->assertOk()->assertDontSee('href="'.route('merchant.shipping').'"', false);

        $staff->forceFill(['permissions' => ['store']])->save();
        $this->actingAs($staff->fresh(), 'merchant')->get('/merchant')->assertSee('href="'.route('merchant.shipping').'"', false);
        Livewire::test(Shipping::class)->call('edit', $cairo)->set('shipping_fee', '45')->call('save')->assertHasNoErrors()->call('useStore', $cairo);
        $this->assertSame('20.000', $theirs->fresh()->shipping_fee);
        $this->assertSame(1, MerchantShippingRate::query()->count());
    }

    public function test_the_admin_sets_the_extra_price_the_first_weight_and_the_limits(): void
    {
        $this->boss();
        $cairo = Governorate::query()->where('name', 'القاهرة')->sole();
        Livewire::test(AdminShipping::class)->assertSee('أول 5 كجم')->call('edit', $cairo->id)->assertSet('extra_kg_fee', '0.00')
            ->set('extra_kg_fee', 'x')->call('save')->assertHasErrors('extra_kg_fee')
            ->set('extra_kg_fee', '12.5')->call('save')->assertHasNoErrors();
        $this->assertSame('12.500', $cairo->fresh()->extra_kg_fee);
        $this->assertSame(['0.00', '12.50'], AdminLog::query()->where('action', 'shipping.update')->sole()->changes['كل كجم زيادة']);

        Livewire::test(Settings::class)->assertSet('shipping_base_kg', '5')->assertSet('shipping_max_fee', '')
            ->set('shipping_base_kg', '0')->set('shipping_max_fee', '0')->call('save')->assertHasErrors(['shipping_base_kg', 'shipping_max_fee'])
            ->set('shipping_base_kg', '٣')->set('shipping_max_fee', '150')->set('shipping_max_extra_kg_fee', '20')->call('save')->assertHasNoErrors()
            ->assertSet('shipping_max_fee', '150.00');
        $this->assertSame(3, ShippingRates::baseKg());
        $this->assertSame([15000, 2000], [ShippingRates::limit(ShippingRates::MAX_FEE), ShippingRates::limit(ShippingRates::MAX_EXTRA_KG)]);
        Livewire::test(Settings::class)->set('shipping_max_fee', '')->call('save')->assertHasNoErrors();
        $this->assertNull(ShippingRates::limit(ShippingRates::MAX_FEE));
    }

    public function test_the_product_form_needs_the_weight_and_all_three_sides_or_none(): void
    {
        $this->boss();
        $product = OwnerStore::get()->products()->firstOrFail();
        $form = Livewire::test(ProductForm::class, ['product' => $product])
            ->set('weight', '')->call('save')->assertHasErrors('weight')
            ->set('weight', '0')->call('save')->assertHasErrors('weight')
            ->set('weight', '٣')->set('length', '60')->call('save')->assertHasErrors(['width', 'height'])->assertHasNoErrors('weight')
            ->set('width', '40')->set('height', '900')->call('save')->assertHasErrors('height')
            ->set('height', '40')->call('save')->assertHasNoErrors();
        $form->assertRedirect(route('admin.store.products'));
        $this->assertSame(['3.000', 60, 40, 40], array_values($product->fresh()->only(['weight', 'length', 'width', 'height'])));
        $this->assertSame(['—', '60 × 40 × 40'], AdminLog::query()->latest('id')->first()->changes['أبعاد الشحنة (سم)']);
    }

    public function test_an_edit_saved_before_the_size_fields_can_still_be_approved(): void
    {
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $data = ProductData::from($product);
        unset($data['length'], $data['width'], $data['height']);
        $data['name'] = 'قدر أكبر';
        $this->assertSame(['الاسم'], array_column(ProductData::diff(ProductData::from($product), $data), 'field'));
        ProductData::apply($product, $data);
        $this->assertSame('قدر أكبر', $product->fresh()->name);
        $this->assertSame(ProductStatus::Approved, $product->fresh()->status);
    }

    public function test_the_shipping_weight_shows_to_the_panels_and_not_to_the_buyer(): void
    {
        $merchant = $this->taxedMerchant();
        $this->extra();
        $this->weigh('TF-POT', '7.500');
        $order = $this->placeOrder(['TF-POT' => 1], governorate: 'القاهرة');
        $this->confirm($order);

        $this->get('/checkout/done')->assertOk()->assertDontSee('الوزن المحسوب');
        $this->actingAs($merchant->users()->sole(), 'merchant')->get('/merchant/orders/'.$order->number)->assertOk()->assertSee('الوزن المحسوب للشحن')->assertSee('7.5 كجم');
        $this->boss();
        $this->get('/admin/orders/'.$order->number)->assertOk()->assertSee('7.5 كجم');
    }
}
