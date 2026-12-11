<?php

namespace Tests\Feature;

use App\Cart\Cart;
use App\Catalog\Catalog;
use App\Catalog\MockCatalog;
use App\Livewire\AddToCart;
use App\Livewire\CartPage;
use Livewire\Livewire;
use Tests\TestCase;

/** Cart rules from docs/05-storefront.md, part 5. */
class CartTest extends TestCase
{
    /** Use the mock catalog with some products changed. */
    private function catalog(array $changes = [], array $remove = []): void
    {
        $data = require resource_path('mock/catalog.php');
        $data['products'] = array_values(array_filter(
            array_map(fn ($p) => array_merge($p, $changes[$p['sku']] ?? []), $data['products']),
            fn ($p) => ! in_array($p['sku'], $remove, true),
        ));
        $path = tempnam(sys_get_temp_dir(), 'catalog').'.php';
        file_put_contents($path, '<?php return '.var_export($data, true).';');
        $this->app->instance(Catalog::class, new MockCatalog($path));
    }

    private function cart(): Cart
    {
        return app(Cart::class);
    }

    public function test_page_shows_empty_cart(): void
    {
        $this->get('/cart')->assertOk()->assertSee('سلتك فارغة.')->assertSee('noindex', false);
    }

    public function test_add_is_capped_at_stock(): void
    {
        $this->catalog();
        Livewire::test(AddToCart::class, ['sku' => 'TF-003'])
            ->call('add', 4)
            ->assertDispatched('toast', message: 'أُضيف غلاية كهربائية إلى السلة')
            ->call('add', 4)
            ->assertDispatched('toast', message: 'المتوفر من هذا المنتج: 5');

        $this->assertSame(5, $this->cart()->quantity('TF-003'));
    }

    public function test_plus_stops_at_stock_and_minus_at_one_removes(): void
    {
        $this->catalog();
        $this->cart()->set('TF-003', 4);

        Livewire::test(CartPage::class)
            ->call('increment', 'TF-003')
            ->call('increment', 'TF-003')
            ->assertSee('645.00');
        $this->assertSame(5, $this->cart()->quantity('TF-003'));

        $this->cart()->set('TF-003', 1);
        Livewire::test(CartPage::class)->call('decrement', 'TF-003')->assertSee('سلتك فارغة.');
        $this->assertSame([], $this->cart()->lines());
    }

    public function test_remove_and_total(): void
    {
        $this->catalog();
        $this->cart()->set('TF-001', 2);
        $this->cart()->set('TF-011', 3);

        Livewire::test(CartPage::class)
            ->assertSee('355.00')
            ->call('remove', 'TF-001')
            ->assertSee('57.00')
            ->assertDontSee('قدر طبخ بغطاء');
    }

    public function test_price_change_is_shown_once_and_new_price_is_used(): void
    {
        $this->catalog();
        $this->cart()->set('TF-001', 2);
        $this->cart()->seen('TF-001', '149.00');

        $this->catalog(['TF-001' => ['price' => '139.50']]);
        Livewire::test(CartPage::class)->assertSee('تغيّر السعر: قدر طبخ بغطاء')->assertSee('279.00');
        Livewire::test(CartPage::class)->assertDontSee('تغير سعر');
    }

    public function test_lower_stock_reduces_quantity(): void
    {
        $this->catalog(['TF-001' => ['qty' => 2]]);
        $this->cart()->set('TF-001', 5);

        Livewire::test(CartPage::class)->assertSee('خُفّضت كمية قدر طبخ بغطاء إلى المتوفر: 2');
        $this->assertSame(2, $this->cart()->quantity('TF-001'));
    }

    public function test_out_of_stock_line_stays_and_blocks_checkout(): void
    {
        $this->catalog(['TF-001' => ['qty' => 0]]);
        $this->cart()->set('TF-001', 1);
        $this->cart()->set('TF-011', 1);

        $review = $this->cart()->review(app(Catalog::class));
        $this->assertTrue($review->blocked);
        $this->assertSame(1900, $review->totalMinor);
        $this->assertCount(2, $review->lines);

        Livewire::test(CartPage::class)
            ->assertSee('احذف المنتجات غير المتوفرة')
            ->call('remove', 'TF-001')
            ->assertDontSee('احذف المنتجات غير المتوفرة')
            ->assertSee(url('/checkout'));
    }

    public function test_missing_product_is_removed(): void
    {
        $this->catalog(remove: ['TF-002']);
        $this->cart()->set('TF-002', 1);

        Livewire::test(CartPage::class)->assertSee('لم يعد موجوداً في المتجر')->assertSee('سلتك فارغة.');
        $this->assertSame([], $this->cart()->lines());
    }
}
