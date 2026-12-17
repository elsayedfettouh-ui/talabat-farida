<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Livewire\CartPage;
use App\Livewire\Checkout;
use App\Livewire\ShippingEstimate;
use App\Models\Governorate;
use App\Orders\ChosenGovernorate;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/**
 * Shipping on the product page (docs/15-pre-launch.md, part 24; D-425 to D-430).
 * Giza is 50.00 with "2 لـ 4 أيام"; the store's pot TF-001 has no tax, the merchant's TF-POT has 14%.
 */
class ShippingEstimateTest extends TestCase
{
    use MakesOrders;

    public function test_the_product_page_lists_only_open_governorates_until_one_is_chosen(): void
    {
        $html = $this->followingRedirects()->get('/products/TF-001')->assertOk()
            ->assertSee('اختر محافظتك')->assertSee('يُحسب الشحن لكل شحنة')->assertDontSee('يُحسب في صفحة الدفع حسب المحافظة')
            ->getContent();
        $this->assertStringContainsString('<option value="الجيزة">', $html);
        $this->assertStringNotContainsString('<option value="الأقصر">', $html, 'a closed governorate is not offered');
        $this->assertStringNotContainsString('الشحن إلى', $html);
    }

    public function test_the_shipping_is_this_products_with_its_tax_and_the_delivery_time(): void
    {
        $this->taxedMerchant();
        Livewire::test(ShippingEstimate::class, ['taxed' => false])->set('governorate', 'الجيزة')
            ->assertSee('الشحن إلى الجيزة:')->assertSee('50.00 ج.م')->assertSee('، والتوصيل خلال 2 لـ 4 أيام');
        Livewire::test(ShippingEstimate::class, ['taxed' => true])->assertSet('governorate', 'الجيزة')->assertSee('57.00 ج.م');

        // Without a delivery time, only the price.
        Governorate::query()->where('name', 'الجيزة')->update(['delivery_days' => null]);
        Livewire::test(ShippingEstimate::class, ['taxed' => false])->assertSee('الشحن إلى الجيزة:')->assertDontSee('والتوصيل خلال');

        // A name not in the list is refused.
        Livewire::test(ShippingEstimate::class)->set('governorate', 'الأقصر')->assertSet('governorate', '')->assertDontSee('الشحن إلى');
        $this->assertNull(session(ChosenGovernorate::SESSION));
    }

    public function test_the_choice_carries_to_other_products_the_cart_and_checkout(): void
    {
        $this->taxedMerchant();
        Livewire::test(ShippingEstimate::class, ['taxed' => false])->set('governorate', 'الجيزة');
        $this->assertSame('الجيزة', session(ChosenGovernorate::SESSION));

        $this->followingRedirects()->get('/products/TF-POT')->assertOk()->assertSee('الشحن إلى الجيزة:')->assertSee('57.00');

        // Two shipments to Giza: 50.00 and 57.00.
        $cart = app(Cart::class);
        $cart->set('TF-001', 1);
        $cart->set('TF-POT', 1);
        Livewire::test(CartPage::class)->assertSeeInOrder(['الشحن', '(الجيزة)'])->assertSee('107.00')->assertDontSee('يُحسب في صفحة الدفع حسب المحافظة');

        Livewire::test(Checkout::class)->assertSet('city', 'الجيزة')
            ->set('city', 'القاهرة');
        $this->assertSame('القاهرة', session(ChosenGovernorate::SESSION), 'a change at checkout is kept too');
        Livewire::test(ShippingEstimate::class)->assertSet('governorate', 'القاهرة');
    }

    public function test_a_governorate_closed_after_it_was_chosen_is_forgotten(): void
    {
        session()->put(ChosenGovernorate::SESSION, 'الجيزة');
        Governorate::query()->where('name', 'الجيزة')->update(['is_active' => false]);
        app(Cart::class)->set('TF-001', 1);

        Livewire::test(CartPage::class)->assertSee('يُحسب في صفحة الدفع حسب المحافظة');
        $this->assertNull(session(ChosenGovernorate::SESSION));
        Livewire::test(Checkout::class)->assertSet('city', '');
        Livewire::test(ShippingEstimate::class)->assertSet('governorate', '')->assertDontSee('الشحن إلى');
    }
}
