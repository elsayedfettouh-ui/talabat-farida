<?php

namespace Tests\Feature;

use App\Catalog\Catalog;
use App\Catalog\Category;
use App\Catalog\Filters;
use App\Catalog\ListCatalog;
use App\Catalog\Product;
use App\Catalog\SearchText;
use App\Catalog\Variant;
use App\Livewire\CatalogListing;
use App\Models\Merchant;
use Livewire\Livewire;
use Tests\TestCase;

/** Arabic search: text clean-up, every word in any order, and the "best" sort (docs/15-pre-launch.md, part 14). */
class ArabicSearchTest extends TestCase
{
    public function test_the_text_is_prepared_the_same_way_for_every_spelling(): void
    {
        $this->assertSame(['غلايه'], SearchText::words('الغلاية'));
        $this->assertSame(['غلايه'], SearchText::words('غَلّايَةـ'));
        $this->assertSame(['اسود'], SearchText::words('أسود'));
        $this->assertSame(['مقلاه'], SearchText::words('مقلاة'));
        $this->assertSame(['مستشفي'], SearchText::words('مستشفى'));
        $this->assertSame(['tf-001'], SearchText::words('TF-٠٠١'));
        $this->assertSame(['غلاي'], SearchText::words('غلايات'));
        $this->assertSame(['غلاي'], SearchText::words('الغلايات'));
    }

    public function test_short_words_keep_their_al_and_at_and_single_letters_are_dropped(): void
    {
        $this->assertSame(['الف'], SearchText::words('الف'));
        $this->assertSame(['بات'], SearchText::words('بات'));
        $this->assertSame(['قدر', 'غطاء'], SearchText::words('قدر و غطاء'));
        $this->assertSame(['5'], SearchText::words('و ٥'));
        $this->assertSame([], SearchText::words('و'));
    }

    /** Each row of the examples table in part 14.6, on the products of the dev store. */
    public function test_the_examples_find_their_products_in_order(): void
    {
        $catalog = $this->devCatalog();

        $this->assertSame([14, 3, 15], $this->ids($catalog->search('غلايه')));
        $this->assertSame([14, 3, 15], $this->ids($catalog->search('الغلاية')));
        $this->assertSame([15, 14, 3], $this->ids($catalog->search('غلايات')));
        $this->assertSame([3, 15], $this->ids($catalog->search('كهربائية غلاية')));
        $this->assertSame([2], $this->ids($catalog->search('مقلاه')));
        $this->assertSame([17, 15], $this->ids($catalog->search('اسود')));
        $this->assertSame([9, 1], $this->ids($catalog->search('محكم')));
        $this->assertSame([14, 13, 1], $this->ids($catalog->search('tf-٠٠١')));
    }

    public function test_every_word_must_be_found(): void
    {
        $catalog = $this->devCatalog();

        $this->assertSame([14], $this->ids($catalog->search('لتر ستانلس')));
        $this->assertSame([], $this->ids($catalog->search('غلاية مقلاة')));
        // A variant SKU other than the first one, and an option value.
        $this->assertSame([15], $this->ids($catalog->search('TF-0024')));
        $this->assertSame([15], $this->ids($catalog->search('1.5 لتر ابيض')));
        // The category name.
        $this->assertSame([15, 14, 3], $this->ids($catalog->search('أجهزة')));
    }

    public function test_the_other_sorts_and_the_filters_still_work_on_search(): void
    {
        $catalog = $this->devCatalog();

        $this->assertSame([15, 14, 3], $this->ids($catalog->search('غلايه', new Filters(sort: 'new'))));
        $this->assertSame([3, 14, 15], $this->ids($catalog->search('غلايه', new Filters(sort: 'low'))));
        $this->assertSame([15, 14, 3], $this->ids($catalog->search('غلايه', new Filters(sort: 'high'))));
        $this->assertSame([14, 15], $this->ids($catalog->search('غلايه', new Filters(inStockOnly: true, sort: 'best'))));
    }

    public function test_best_is_the_default_on_search_only_and_stays_out_of_the_link(): void
    {
        $this->app->instance(Catalog::class, $this->devCatalog());

        $search = Livewire::test(CatalogListing::class, ['title' => 'بحث', 'query' => 'غلايه'])
            ->assertSet('sort', '')
            ->assertSeeInOrder(['<option value="">'.__('store.listing.sorts.best'), 'value="new"', 'value="low"', 'value="high"'], false);
        $this->assertSame([14, 3, 15], $this->ids($search->viewData('products')));
        $search->set('sort', 'low');
        $this->assertSame([3, 14, 15], $this->ids($search->viewData('products')));
        $search->set('sort', 'best')->assertSet('sort', '');

        $category = Livewire::test(CatalogListing::class, ['title' => 'أجهزة المطبخ', 'category' => 'dev'])
            ->assertSet('sort', '')
            ->assertDontSee(__('store.listing.sorts.best'))
            ->assertSee('<option value="">'.__('store.listing.sorts.new'), false);
        $this->assertSame([15, 14, 3], $this->ids($category->viewData('products')));
        $category->set('sort', 'best')->assertSet('sort', '');

        Livewire::withQueryParams(['sort' => 'new'])
            ->test(CatalogListing::class, ['title' => 'أجهزة المطبخ', 'category' => 'dev'])
            ->assertSet('sort', '');
    }

    public function test_the_search_page_finds_other_spellings(): void
    {
        $this->get('/search?q='.rawurlencode('الغلايه'))->assertOk()
            ->assertSee('نتائج البحث: الغلايه')
            ->assertSee('غلاية كهربائية');
        $this->get('/search?q='.rawurlencode('غطاء قدر'))->assertOk()->assertSee('قدر طبخ بغطاء');
    }

    public function test_nothing_left_to_search_for_goes_home(): void
    {
        $this->get('/search?q='.rawurlencode('و'))->assertRedirect(route('home'));
        $this->get('/search?q='.rawurlencode('ـَ'))->assertRedirect(route('home'));
    }

    public function test_the_merchant_name_is_never_searched(): void
    {
        Merchant::query()->update(['trade_name' => 'زمردستان']);

        $this->assertSame([], app(Catalog::class)->search('زمردستان'));
        $this->get('/search?q='.rawurlencode('زمردستان'))->assertOk()->assertSee('لا توجد نتائج لـ «زمردستان».');
    }

    /** 2000 products: the first search, with the text prepared, stays well under a second. */
    public function test_search_stays_fast_on_2000_products(): void
    {
        $products = [];
        for ($i = 2000; $i >= 1; $i--) {
            $products[] = new Product(
                sku: 'TF-'.$i, name: 'منتج تجريبي رقم '.$i, description: str_repeat('وصف طويل للمنتج بالكلمات العربية والأرقام ', 6).$i,
                price: '10.00', qty: 1, category: 'dev', art: 'basket', id: $i,
                options: [['name' => 'اللون', 'values' => [['id' => 1, 'value' => 'أحمر'], ['id' => 2, 'value' => 'أزرق']]]],
            );
        }
        $catalog = $this->catalog($products);

        $start = hrtime(true);
        $found = $catalog->search('المنتجات العربيه 1999');
        $catalog->search('ازرق');
        $ms = (hrtime(true) - $start) / 1e6;

        $this->assertSame([1999], $this->ids($found));
        $this->assertLessThan(1000, $ms, "Two searches on 2000 products took {$ms} ms.");
    }

    /** The approved products of the dev store on 2026-12-15 that the examples use, newest first. */
    private function devCatalog(): ListCatalog
    {
        $one = fn (string $sku) => [new Variant(sku: $sku, label: null, price: '1.00', basePrice: '1.00', qty: 1)];

        return $this->catalog([
            new Product(sku: 'TF-BAG-BK', name: 'شنطة سفر', description: 'شنطة بعجلات.', price: '300.00', qty: 3, category: 'store', art: 'basket', id: 17,
                variants: [...$one('TF-BAG-BK'), ...$one('TF-BAG-WH')],
                options: [['name' => 'اللون', 'values' => [['id' => 1, 'value' => 'أسود'], ['id' => 2, 'value' => 'أبيض']]]]),
            new Product(sku: 'TF-0021', name: 'غلاي كهربائية براون', description: 'غلاية كهربائية 2000 واط سعة 2 لتر', price: '400.00', qty: 4, category: 'dev', art: 'basket', id: 15,
                variants: [...$one('TF-0021'), ...$one('TF-0022'), ...$one('TF-0023'), ...$one('TF-0024')],
                options: [
                    ['name' => 'اللون', 'values' => [['id' => 3, 'value' => 'اسود'], ['id' => 4, 'value' => 'ابيض']]],
                    ['name' => 'السعة', 'values' => [['id' => 5, 'value' => '2 لتر'], ['id' => 6, 'value' => 'لتر 1.5']]],
                ]),
            new Product(sku: 'TF-0014', name: 'غلاية ستانلس 1.7 لتر', description: 'غلاية من الستانلس.', price: '250.00', qty: 2, category: 'dev', art: 'basket', id: 14),
            new Product(sku: 'TF-0013', name: 'طقم سكاكين', description: 'سكاكين للمطبخ.', price: '90.00', qty: 6, category: 'cook', art: 'basket', id: 13),
            new Product(sku: 'TF-009', name: 'برطمان حفظ', description: 'برطمان بغطاء محكم للبقوليات والتوابل.', price: '35.00', qty: 30, category: 'store', art: 'basket', id: 9),
            new Product(sku: 'TF-003', name: 'غلاية كهربائية', description: 'غلاية بمقبض مريح ومؤشر لمستوى الماء.', price: '129.00', qty: 0, category: 'dev', art: 'basket', id: 3),
            new Product(sku: 'TF-002', name: 'مقلاة غير لاصقة', description: 'مقلاة بمقبض طويل وسطح سهل التنظيف.', price: '89.00', qty: 20, category: 'cook', art: 'basket', id: 2),
            new Product(sku: 'TF-001', name: 'قدر طبخ بغطاء', description: 'قدر بمقابض جانبية وغطاء محكم للطبخ اليومي.', price: '149.00', qty: 12, category: 'cook', art: 'basket', id: 1),
        ]);
    }

    /** @param  list<Product>  $products */
    private function catalog(array $products): ListCatalog
    {
        return new class($products) extends ListCatalog
        {
            /** @param  list<Product>  $products */
            public function __construct(private readonly array $products) {}

            protected function load(): array
            {
                return [
                    'categories' => [
                        new Category('cook', 'أدوات الطبخ'),
                        new Category('store', 'التخزين والتنظيم'),
                        new Category('dev', 'أجهزة المطبخ'),
                    ],
                    'products' => $this->products,
                ];
            }
        };
    }

    /**
     * @param  list<Product>  $products
     * @return list<int>
     */
    private function ids(array $products): array
    {
        return array_map(fn (Product $p) => $p->id, $products);
    }
}
