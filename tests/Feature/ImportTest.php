<?php

namespace Tests\Feature;

use App\Admin\OwnerStore;
use App\Enums\ProductStatus;
use App\Imports\Sheet;
use App\Imports\Workbook;
use App\Livewire\Admin\Import;
use App\Livewire\Admin\ProductForm;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The Excel import page: products, categories and shipping (docs/15-pre-launch.md, part 11). */
class ImportTest extends TestCase
{
    use MakesOrders;

    private const PRODUCT_KEYS = ['ref', 'name', 'description', 'category', 'weight', 'option1', 'value1', 'option2', 'value2', 'sku', 'price', 'compare_at_price', 'qty'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // Photos keep their original on the private disk (docs/15-pre-launch.md, part 15.3).
        Storage::fake('local');
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    /**
     * The sheet as downloaded, with its data rows replaced by $rows (key => value), saved as an upload.
     *
     * @param  list<array<string, string>>  $rows
     */
    private function sheet(string $type, array $rows, ?callable $edit = null): UploadedFile
    {
        $book = Workbook::make(Sheet::for($type));
        $ws = $book->getSheet(0);
        $keys = Sheet::for($type)->keys();
        $ws->removeRow(Workbook::DATA_ROW, max(1, $ws->getHighestRow() - Workbook::DATA_ROW + 1));
        foreach ($rows as $i => $row) {
            foreach ($keys as $c => $key) {
                $ws->setCellValue([$c + 1, Workbook::DATA_ROW + $i], $row[$key] ?? '');
            }
        }
        if ($edit) {
            $edit($book);
        }
        $path = tempnam(sys_get_temp_dir(), 'xl');
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();
        $content = file_get_contents($path);
        unlink($path);

        return UploadedFile::fake()->createWithContent($type.'.xlsx', $content);
    }

    private function upload(string $type, UploadedFile $file)
    {
        return Livewire::test(Import::class)->set('files.'.$type, $file)->call('importSheet', $type);
    }

    private function product(array $row): array
    {
        return array_merge(array_fill_keys(self::PRODUCT_KEYS, ''), $row);
    }

    public function test_only_the_admin_opens_the_page_and_its_sheets(): void
    {
        $this->get('/admin/import')->assertOk()->assertSee(__('import.title'))->assertSee('href="'.route('admin.import').'"', false);
        $this->get('/admin/import/products')->assertOk()->assertDownload();
        $this->get('/admin/import/orders')->assertNotFound();
        // In the browser $wire.upload() is Livewire's own file upload, so the button must call another name.
        $this->get('/admin/import')->assertSee("wire:submit=\"importSheet('products')\"", false);
        $this->assertFalse(method_exists(Import::class, 'upload'));

        auth('admin')->logout();
        $merchant = $this->taxedMerchant();
        $this->actingAs($merchant->users()->firstOrFail(), 'merchant');
        $this->get('/admin/import')->assertRedirect();
        $this->get('/admin/import/products')->assertRedirect();
    }

    public function test_each_sheet_downloads_with_headings_hidden_keys_current_data_and_dropdowns(): void
    {
        foreach (Sheet::TYPES as $type) {
            $response = $this->get('/admin/import/'.$type)->assertOk();
            $path = tempnam(sys_get_temp_dir(), 'xl');
            file_put_contents($path, $response->streamedContent());
            $book = IOFactory::load($path);
            $ws = $book->getSheet(0);

            $this->assertSame($type, $book->getProperties()->getCustomPropertyValue(Workbook::PROPERTY));
            $this->assertTrue($ws->getRightToLeft());
            $this->assertSame(__('import.'.$type.'.columns.name'), $ws->getCell([array_search('name', Sheet::for($type)->keys(), true) + 1, 1])->getValue());
            $this->assertSame(Sheet::for($type)->keys()[0], $ws->getCell('A2')->getValue());
            $this->assertFalse($ws->getRowDimension(2)->getVisible());

            match ($type) {
                'products' => $this->assertSame('TF-001', (string) $ws->getCell('M3')->getValue()),
                'categories' => $this->assertSame(Category::query()->orderBy('sort_order')->value('slug'), $ws->getCell('B3')->getValue()),
                'shipping' => $this->assertSame(27, count(array_filter($ws->rangeToArray('A3:A1002', null, false, false, false), fn ($r) => $r[0] !== null && $r[0] !== ''))),
            };
            $col = ['products' => 'D', 'categories' => 'C', 'shipping' => 'E'][$type];
            $this->assertSame(DataValidation::TYPE_LIST, $ws->getCell($col.'3')->getDataValidation()->getType());
            $book->disconnectWorksheets();
            unlink($path);
        }
    }

    public function test_new_products_are_drafts_until_they_get_images(): void
    {
        $file = $this->sheet('products', [
            $this->product(['ref' => '1', 'name' => 'طقم أكواب زجاج', 'description' => '6 أكواب 300 مل', 'category' => 'التقديم والسفرة', 'weight' => '1.2', 'sku' => 'XL-CUP6', 'price' => '249', 'compare_at_price' => '299', 'qty' => '15']),
            $this->product(['ref' => '2', 'name' => 'مريلة مطبخ', 'description' => 'قطن', 'category' => 'أدوات الطبخ', 'weight' => '1', 'option1' => 'اللون', 'value1' => 'أحمر', 'sku' => 'XL-APR-R', 'price' => '١٢٠', 'qty' => '10']),
            $this->product(['ref' => '2', 'option1' => 'اللون', 'value1' => 'أزرق', 'sku' => 'XL-APR-B', 'price' => '120.5', 'qty' => '8']),
        ]);
        $this->upload('products', $file)->assertHasNoErrors()->assertSet('problems', [])
            ->assertSee(__('import.saved', ['created' => 2, 'updated' => 0, 'same' => 0]))->assertSee('مريلة مطبخ');

        $cups = ProductVariant::where('sku', 'XL-CUP6')->sole()->product;
        $apron = ProductVariant::where('sku', 'XL-APR-R')->sole()->product;
        $this->assertSame(ProductStatus::Draft, $cups->status);
        $this->assertSame(OwnerStore::get()->id, $cups->merchant_id);
        $this->assertSame('1.200', $cups->weight);
        $this->assertSame('299.000', $cups->variants->sole()->compare_at_price);
        $this->assertTrue($apron->has_variants);
        $this->assertSame(['أحمر', 'أزرق'], $apron->options->sole()->values->pluck('value')->all());
        $this->assertSame('120.500', ProductVariant::where('sku', 'XL-APR-B')->value('price'));
        $this->assertSame(1, AdminLog::where('action', 'import.products')->count());

        // A draft is not in the store; the owner list marks it.
        $this->get('/products/'.$cups->id)->assertNotFound();
        $this->get('/admin/store/products')->assertSee(__('admin.product_status.draft'));

        // Saved from the form with an image, it shows in the store.
        Livewire::test(ProductForm::class, ['product' => $cups])
            ->set('newPhotos', [UploadedFile::fake()->image('cups.jpg')])
            ->call('save')->assertHasNoErrors();
        $this->assertSame(ProductStatus::Approved, $cups->fresh()->status);
        // The page above cached the catalog for this test's app, so read what the store shows directly.
        $this->assertTrue(Product::query()->visible()->whereKey($cups->id)->exists());
    }

    public function test_a_known_sku_updates_its_product_and_keeps_variants_left_out(): void
    {
        $owner = ProductVariant::where('sku', 'TF-001')->sole()->product;
        $this->upload('products', $this->sheet('products', [
            $this->product(['ref' => 'a', 'name' => 'اسم معدّل', 'description' => $owner->description, 'category' => $owner->category->name, 'sku' => 'tf-001', 'price' => '99', 'qty' => '3']),
        ]))->assertHasNoErrors()->assertSee(__('import.saved', ['created' => 0, 'updated' => 1, 'same' => 0]));

        $owner->refresh();
        $this->assertSame('اسم معدّل', $owner->name);
        $this->assertSame('TF-001', $owner->variants->sole()->sku, 'A SKU matched in other letter case keeps how it was saved.');
        $this->assertSame(ProductStatus::Approved, $owner->status);
        $this->assertSame('99.000', $owner->variants->sole()->price);
        $this->assertSame(1, AdminLog::where('action', 'store_product.update')->where('subject_id', $owner->id)->count());

        // A product with options gets a new value and keeps the variant missing from the sheet.
        $this->upload('products', $this->sheet('products', [
            $this->product(['ref' => '2', 'name' => 'مريلة', 'description' => 'قطن', 'category' => 'أدوات الطبخ', 'weight' => '1', 'option1' => 'اللون', 'value1' => 'أحمر', 'sku' => 'XL-R', 'price' => '120', 'qty' => '10']),
            $this->product(['ref' => '2', 'option1' => 'اللون', 'value1' => 'أزرق', 'sku' => 'XL-B', 'price' => '120', 'qty' => '8']),
        ]));
        $apron = ProductVariant::where('sku', 'XL-R')->sole()->product;
        $this->upload('products', $this->sheet('products', [
            $this->product(['ref' => '2', 'name' => 'مريلة', 'description' => 'قطن', 'category' => 'أدوات الطبخ', 'weight' => '1', 'option1' => 'اللون', 'value1' => 'أخضر', 'sku' => 'XL-G', 'price' => '130', 'qty' => '5']),
            $this->product(['ref' => '2', 'option1' => 'اللون', 'value1' => 'أحمر', 'sku' => 'XL-R', 'price' => '125', 'qty' => '9']),
        ]))->assertHasNoErrors()->assertSee(__('import.saved', ['created' => 0, 'updated' => 1, 'same' => 0]));
        $apron->refresh();
        $this->assertSame(['XL-B', 'XL-G', 'XL-R'], $apron->variants->pluck('sku')->sort()->values()->all());
        $this->assertSame('125.000', ProductVariant::where('sku', 'XL-R')->value('price'));
        $this->assertSame(ProductStatus::Draft, $apron->status);

        // The same sheet again changes nothing.
        $this->upload('products', $this->sheet('products', [
            $this->product(['ref' => 'a', 'name' => 'اسم معدّل', 'description' => $owner->description, 'category' => $owner->category->name, 'sku' => 'TF-001', 'price' => '99', 'qty' => '3']),
        ]))->assertSee(__('import.saved', ['created' => 0, 'updated' => 0, 'same' => 1]));
    }

    public function test_an_empty_sku_gets_the_next_automatic_one_and_headings_give_examples(): void
    {
        $book = Workbook::make(Sheet::for('products'));
        $this->assertSame('اسم الخيار 1 (مثل: اللون)', $book->getSheet(0)->getCell('I1')->getValue());
        $this->assertSame('قيمة الخيار 1 (مثل: أحمر)', $book->getSheet(0)->getCell('J1')->getValue());
        $book->disconnectWorksheets();

        // The demo SKUs go up to TF-012; a SKU typed in the sheet is not handed out again.
        $this->upload('products', $this->sheet('products', [
            $this->product(['ref' => '13', 'name' => 'شنطة سفر', 'description' => 'شنطة سفر كبيرة', 'category' => 'أدوات الطبخ', 'weight' => '1', 'option1' => 'اللون', 'value1' => 'أسود', 'price' => '900', 'qty' => '20']),
            $this->product(['ref' => '13', 'option1' => 'اللون', 'value1' => 'أبيض', 'sku' => 'TF-0013', 'price' => '800', 'qty' => '20']),
            $this->product(['ref' => '14', 'name' => 'منتج آخر', 'description' => 'وصف', 'category' => 'أدوات الطبخ', 'weight' => '1', 'price' => '10', 'qty' => '1']),
        ]))->assertHasNoErrors()->assertSet('problems', [])->assertSee(__('import.saved', ['created' => 2, 'updated' => 0, 'same' => 0]));

        $this->assertSame('أسود', ProductVariant::where('sku', 'TF-0014')->sole()->optionValue1->value);
        $this->assertSame('أبيض', ProductVariant::where('sku', 'TF-0013')->sole()->optionValue1->value);
        $this->assertSame('منتج آخر', ProductVariant::where('sku', 'TF-0015')->sole()->product->name);
    }

    public function test_one_bad_row_saves_nothing_and_lists_rows_and_columns(): void
    {
        $merchantSku = $this->taxedMerchant('M-POT')->products()->first()->variants()->value('sku');
        $before = Product::count();
        $component = $this->upload('products', $this->sheet('products', [
            $this->product(['ref' => '1', 'name' => 'منتج سليم', 'description' => 'وصف', 'category' => 'أدوات الطبخ', 'weight' => '1', 'sku' => 'XL-OK', 'price' => '10', 'qty' => '1']),
            $this->product(['ref' => '2', 'name' => 'منتج', 'description' => 'وصف', 'category' => 'غير موجود', 'weight' => '1', 'sku' => 'XL-OK', 'price' => '0', 'compare_at_price' => '5', 'qty' => '-1']),
            $this->product(['ref' => '3', 'name' => 'منتج تاجر', 'description' => 'وصف', 'category' => 'أدوات الطبخ', 'weight' => '1', 'sku' => $merchantSku, 'price' => '10', 'qty' => '1']),
            $this->product(['ref' => '4', 'name' => 'بلا خيارات', 'description' => 'وصف', 'category' => 'أدوات الطبخ', 'weight' => '1', 'sku' => 'XL-1', 'price' => '10', 'qty' => '1']),
            $this->product(['ref' => '4', 'name' => 'اسم مختلف', 'sku' => 'XL-2', 'price' => '10', 'qty' => '1']),
        ]));

        $problems = $component->get('problems');
        $has = fn (int $row, string $key, string $message) => $this->assertContains(
            ['row' => $row, 'column' => __('import.products.columns.'.$key), 'message' => $message], $problems);
        $has(4, 'category', __('import.pick'));
        $has(4, 'sku', __('import.errors.twice', ['row' => 3]));
        $has(4, 'price', __('import.errors.price', ['n' => 2]));
        $has(4, 'qty', __('import.errors.qty'));
        $has(5, 'sku', __('import.errors.sku_merchant'));
        $has(7, 'name', __('import.errors.same', ['row' => 6]));
        $has(7, 'sku', __('import.errors.one_row'));
        $component->assertSee(__('import.failed'));
        $this->assertSame($before, Product::count());
        $this->assertSame(0, AdminLog::where('action', 'import.products')->count());
    }

    public function test_the_weight_and_the_size_for_shipping(): void
    {
        $row = fn (array $cells) => $this->product($cells + ['name' => 'سجادة', 'description' => 'وصف', 'category' => 'أدوات الطبخ', 'price' => '10', 'qty' => '1']);
        $problems = $this->upload('products', $this->sheet('products', [
            $row(['ref' => '1', 'sku' => 'XL-1']),
            $row(['ref' => '2', 'sku' => 'XL-2', 'weight' => '0']),
            $row(['ref' => '3', 'sku' => 'XL-3', 'weight' => '2', 'length' => '60']),
            $row(['ref' => '4', 'sku' => 'XL-4', 'weight' => '2', 'length' => '60', 'width' => '4.5', 'height' => '501']),
        ]))->get('problems');
        $columns = __('import.products.columns');
        $this->assertSame([
            [3, $columns['weight'], __('import.errors.required')],
            [4, $columns['weight'], __('import.errors.weight')],
            [5, $columns['width'], __('import.errors.size_all')],
            [5, $columns['height'], __('import.errors.size_all')],
            [6, $columns['width'], __('import.errors.size', ['max' => 500])],
            [6, $columns['height'], __('import.errors.size', ['max' => 500])],
        ], array_map(array_values(...), $problems));

        $this->upload('products', $this->sheet('products', [$row(['ref' => '1', 'sku' => 'XL-1', 'weight' => '٣', 'length' => '60', 'width' => '40', 'height' => '40'])]))->assertSet('problems', []);
        $product = ProductVariant::where('sku', 'XL-1')->sole()->product;
        $this->assertSame(['3.000', 60, 40, 40], array_values($product->only(['weight', 'length', 'width', 'height'])));

        // The extra kilogram's price, and an empty cell as zero.
        $this->upload('shipping', $this->sheet('shipping', [['name' => 'أسوان', 'shipping_fee' => '95', 'extra_kg_fee' => '12.5', 'is_active' => 'نعم']]))->assertSet('problems', []);
        $this->assertSame('12.500', Governorate::where('name', 'أسوان')->value('extra_kg_fee'));
        $this->upload('shipping', $this->sheet('shipping', [['name' => 'أسوان', 'shipping_fee' => '95', 'is_active' => 'نعم']]))->assertSet('problems', []);
        $this->assertSame('0.000', Governorate::where('name', 'أسوان')->value('extra_kg_fee'));
    }

    public function test_limits_and_wrong_files_are_refused_whole(): void
    {
        $rows = [];
        for ($i = 1; $i <= 101; $i++) {
            $rows[] = $this->product(['ref' => (string) $i, 'name' => 'منتج '.$i, 'description' => 'وصف', 'category' => 'أدوات الطبخ', 'weight' => '1', 'sku' => 'XL-'.$i, 'price' => '10', 'qty' => '1']);
        }
        $this->assertSame(__('import.errors.products', ['max' => 100]), $this->upload('products', $this->sheet('products', $rows))->get('problems')[0]['message']);

        $this->upload('products', $this->sheet('categories', [['name' => 'جديد', 'slug' => 'new']]))
            ->assertHasErrors('files.products')->assertSee(__('import.bad.type', ['name' => __('import.products.title')]));
        $this->upload('categories', $this->sheet('categories', [['name' => 'جديد', 'slug' => 'new']], fn ($book) => $book->getSheet(0)->setCellValue('B2', 'link')))
            ->assertSee(__('import.bad.columns', ['name' => __('import.categories.title')]));
        $this->upload('categories', UploadedFile::fake()->createWithContent('cats.xlsx', 'not a sheet'))->assertSee(__('import.bad.file'));
        $this->upload('categories', UploadedFile::fake()->createWithContent('cats.csv', 'name,slug'))->assertHasErrors(['files.categories' => 'extensions']);
        $this->upload('categories', $this->sheet('categories', []))->assertSee(__('import.bad.empty'));
    }

    public function test_categories_are_added_at_the_end_or_updated_by_slug(): void
    {
        $first = Category::query()->orderBy('sort_order')->firstOrFail();
        $last = (int) Category::max('sort_order');
        $this->upload('categories', $this->sheet('categories', [
            ['name' => 'اسم جديد للأول', 'slug' => $first->slug, 'art' => 'mug'],
            ['name' => 'الحدائق', 'slug' => 'Garden', 'art' => ''],
        ]))->assertHasNoErrors()->assertSee(__('import.saved', ['created' => 1, 'updated' => 1, 'same' => 0]));

        $this->assertSame(['اسم جديد للأول', 'mug'], [$first->fresh()->name, $first->fresh()->art]);
        $garden = Category::where('slug', 'garden')->sole();
        $this->assertSame($last + 1, $garden->sort_order);

        $garden->delete();
        $this->assertSame(__('import.errors.slug_deleted'), $this->upload('categories', $this->sheet('categories', [['name' => 'x', 'slug' => 'garden']]))->get('problems')[0]['message']);
        $this->assertSame(__('import.pick'), $this->upload('categories', $this->sheet('categories', [['name' => 'x', 'slug' => 'x', 'art' => 'rocket']]))->get('problems')[0]['message']);
    }

    public function test_shipping_updates_only_the_governorates_in_the_sheet(): void
    {
        $other = Governorate::where('name', 'الإسكندرية')->sole()->only(['shipping_fee', 'delivery_days', 'is_active']);
        $this->upload('shipping', $this->sheet('shipping', [
            ['name' => 'أسوان', 'shipping_fee' => '95', 'delivery_days' => '4 إلى 6 أيام', 'is_active' => 'نعم'],
        ]))->assertHasNoErrors()->assertSee(__('import.saved', ['created' => 0, 'updated' => 1, 'same' => 0]));

        $aswan = Governorate::where('name', 'أسوان')->sole();
        $this->assertSame(['95.000', '4 إلى 6 أيام', true], [$aswan->shipping_fee, $aswan->delivery_days, $aswan->is_active]);
        $this->assertSame($other, Governorate::where('name', 'الإسكندرية')->sole()->only(['shipping_fee', 'delivery_days', 'is_active']));
        $this->assertSame(1, AdminLog::where('action', 'shipping.update')->count());

        $problems = $this->upload('shipping', $this->sheet('shipping', [
            ['name' => 'الرياض', 'shipping_fee' => '10', 'is_active' => 'نعم'],
            ['name' => 'أسوان', 'shipping_fee' => 'abc', 'is_active' => 'ربما'],
        ]))->get('problems');
        $this->assertSame([__('import.errors.governorate'), __('import.errors.amount', ['n' => 2]), __('import.errors.yes_no')], array_column($problems, 'message'));
    }
}
