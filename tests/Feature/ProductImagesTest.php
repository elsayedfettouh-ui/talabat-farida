<?php

namespace Tests\Feature;

use App\Admin\OwnerStore;
use App\Admin\ProductReview;
use App\Enums\ProductStatus;
use App\Livewire\Admin\ProductForm;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductRevision;
use App\Support\ProductImages;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Product photos as two WebP copies with the original kept aside (docs/15-pre-launch.md, part 15). */
class ProductImagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_a_big_photo_becomes_two_webp_copies_and_the_original_is_kept_aside(): void
    {
        $path = ProductImages::store($this->jpeg(3000, 2000), 'jpg', 7);

        $this->assertMatchesRegularExpression('#^products/7/[A-Za-z0-9]{40}-1200\.webp$#', $path);
        $this->assertSame([1200, 800, IMAGETYPE_WEBP], $this->dims('public', $path));
        $this->assertSame([600, 400, IMAGETYPE_WEBP], $this->dims('public', ProductImages::small($path)));
        $original = 'product-originals/7/'.basename(substr($path, 0, -10)).'.jpg';
        $this->assertSame([3000, 2000, IMAGETYPE_JPEG], $this->dims('local', $original));
        $this->assertSame([1200, 800, IMAGETYPE_JPEG], $this->dims('public', ProductImages::share($path)));
        $this->assertCount(3, Storage::disk('public')->allFiles());

        ProductImages::delete([$path]);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_small_photo_is_not_enlarged_and_a_clear_png_stays_clear(): void
    {
        $image = imagecreatetruecolor(500, 400);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagefilledrectangle($image, 200, 150, 300, 250, imagecolorallocate($image, 200, 30, 30));
        $file = $this->temp('.png');
        imagepng($image, $file);

        $path = ProductImages::store($file, 'png', 3);

        $this->assertSame([500, 400, IMAGETYPE_WEBP], $this->dims('public', $path));
        $this->assertSame([500, 400, IMAGETYPE_WEBP], $this->dims('public', ProductImages::small($path)));
        $copy = imagecreatefromstring(Storage::disk('public')->get(ProductImages::small($path)));
        $this->assertSame(127, (imagecolorat($copy, 5, 5) >> 24) & 0x7F);
        $this->assertSame(0, (imagecolorat($copy, 250, 200) >> 24) & 0x7F);
    }

    public function test_an_upright_phone_photo_is_turned_the_right_way(): void
    {
        // Saved lying down (800×400) with EXIF orientation 6: shown upright as 400×800.
        $path = ProductImages::store($this->jpeg(800, 400, orientation: 6), 'jpg', 3);

        $this->assertSame([400, 800, IMAGETYPE_WEBP], $this->dims('public', $path));
    }

    public function test_a_broken_or_huge_photo_is_refused(): void
    {
        $broken = $this->temp('.jpg');
        file_put_contents($broken, "\xFF\xD8\xFF\xE0broken");
        try {
            ProductImages::store($broken, 'jpg', 3);
            $this->fail('A broken photo was stored.');
        } catch (ValidationException $e) {
            $this->assertSame(['images' => ['يجب أن تكون الصورة JPG أو PNG أو WebP.']], $e->errors());
        }

        // Only the header is read for the size: a PNG header that says 8000×7000 is enough.
        $huge = $this->temp('.png');
        file_put_contents($huge, "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 8000, 7000)."\x08\x06\x00\x00\x00".pack('N', 0));
        try {
            ProductImages::store($huge, 'png', 3);
            $this->fail('A huge photo was stored.');
        } catch (ValidationException $e) {
            $this->assertSame(['images' => ['الصورة كبيرة جداً. صغّرها وارفعها مرة أخرى.']], $e->errors());
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_form_takes_photos_up_to_10_mb_and_each_page_shows_the_right_copy(): void
    {
        $this->signIn();
        $form = Livewire::test(ProductForm::class)
            ->set('newPhotos', [UploadedFile::fake()->create('big.jpg', 10241, 'image/jpeg')])
            ->assertHasErrors('newPhotos.0')->assertSee('الصورة أكبر من 10 ميجابايت.')
            ->assertSee('والحد الأقصى 10 ميجابايت للصورة');

        $form->set('name', 'كاسات زجاج')->set('description', 'طقم كاسات')->set('weight', '1.2')->set('category_id', (string) Category::first()->id)
            ->set('newPhotos', [UploadedFile::fake()->image('one.jpg', 2400, 1800), UploadedFile::fake()->image('two.jpg', 1600, 1600)])->assertHasNoErrors()
            ->set('variants.0.price', '25')->set('variants.0.qty', '3')
            ->call('save')->assertHasNoErrors();

        $product = Product::where('name', 'كاسات زجاج')->sole();
        $paths = $product->images()->orderBy('position')->pluck('path')->all();
        $this->assertTrue(ProductImages::processed($paths[0]) && ProductImages::processed($paths[1]));
        $this->assertSame([1200, 900, IMAGETYPE_WEBP], $this->dims('public', $paths[0]));
        $large = Storage::disk('public')->url($paths[0]);
        $small = Storage::disk('public')->url(ProductImages::small($paths[0]));

        $this->page('/c/'.Category::first()->slug)->assertSee($small, false)->assertDontSee($large, false);
        $this->page('/products/'.$product->id)
            ->assertSee('<img src="'.$large.'" alt="كاسات زجاج"', false)
            ->assertSee('<img src="'.$small.'" alt="" loading="lazy"></button>', false);
        $this->page('/admin/store/products')->assertSee($small, false)->assertDontSee($large, false);

        // Removing a photo deletes both copies and the original.
        Livewire::test(ProductForm::class, ['product' => $product])->call('removeImage', 1)->call('save')->assertHasNoErrors();
        Storage::disk('public')->assertMissing([$paths[1], ProductImages::small($paths[1]), ProductImages::share($paths[1])]);
        $this->assertCount(1, Storage::disk('local')->allFiles(ProductImages::ORIGINALS.'/'.$product->id));
    }

    public function test_deleting_files_of_a_rejected_edit_removes_every_copy(): void
    {
        $path = ProductImages::store($this->jpeg(900, 900), 'jpg', 4);

        ProductReview::deleteFiles([$path, 'demo/art/pan.svg']);

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_command_converts_old_photos_once(): void
    {
        $product = $this->ownerProduct();
        Storage::disk('public')->put('products/'.$product->id.'/old.jpg', (string) file_get_contents($this->jpeg(2000, 1000)));
        $old = $product->images()->create(['path' => 'products/'.$product->id.'/old.jpg', 'position' => 0]);
        $missing = $product->images()->create(['path' => 'products/'.$product->id.'/gone.jpg', 'position' => 1]);
        Storage::disk('public')->put('products/'.$product->id.'/added.jpg', (string) file_get_contents($this->jpeg(300, 300)));
        $revision = new ProductRevision(['data' => ['name' => 'x', 'images' => [
            ['id' => $old->id, 'path' => 'products/'.$product->id.'/old.jpg'],
            ['id' => null, 'path' => 'products/'.$product->id.'/added.jpg'],
        ]]]);
        $revision->product()->associate($product);
        $revision->forceFill(['merchant_user_id' => null])->save();

        $this->artisan('products:images')->expectsOutputToContain('حُوّلت: 2، وتُركت لأنها محوّلة: 0، وفشلت: 1.')->assertFailed();

        $path = $old->fresh()->path;
        $this->assertTrue(ProductImages::processed($path));
        $this->assertSame([1200, 600, IMAGETYPE_WEBP], $this->dims('public', $path));
        Storage::disk('public')->assertMissing('products/'.$product->id.'/old.jpg');
        $this->assertSame('products/'.$product->id.'/gone.jpg', $missing->fresh()->path);
        $images = $revision->fresh()->data['images'];
        $this->assertSame($path, $images[0]['path']);
        $this->assertTrue(ProductImages::processed($images[1]['path']));
        $this->assertCount(2, Storage::disk('local')->allFiles(ProductImages::ORIGINALS.'/'.$product->id));

        // The row and the added photo in the edit already have every copy (part 16.4).
        $missing->delete();
        $this->artisan('products:images')->expectsOutput('حُوّلت: 0، وتُركت لأنها محوّلة: 2، وفشلت: 0.')->assertSuccessful();
    }

    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function ownerProduct(): Product
    {
        $product = new Product(['category_id' => Category::first()->id, 'name' => 'إبريق شاي', 'description' => 'إبريق للتجربة', 'weight' => '1.500']);
        $product->merchant()->associate(OwnerStore::get());
        $product->forceFill(['status' => ProductStatus::Approved])->save();
        $product->variants()->create(['sku' => 'TF-0500', 'price' => '50.000', 'qty' => 5]);

        return $product;
    }

    /** A store or panel page read fresh, as a new request would (the catalog is per request). */
    private function page(string $url)
    {
        $this->app->forgetScopedInstances();

        return $this->get($url)->assertOk();
    }

    /** @return array{int, int, int} Width, height and type of a stored file. */
    private function dims(string $disk, string $path): array
    {
        $info = getimagesize(Storage::disk($disk)->path($path));

        return [$info[0], $info[1], $info[2]];
    }

    private function upload(int $width, int $height): UploadedFile
    {
        return new UploadedFile($this->jpeg($width, $height), 'photo.jpg', 'image/jpeg', null, true);
    }

    /** A JPEG file, with an EXIF orientation when given. */
    private function jpeg(int $width, int $height, ?int $orientation = null): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2), $height, imagecolorallocate($image, 20, 90, 200));
        ob_start();
        imagejpeg($image, null, 85);
        $bytes = (string) ob_get_clean();

        if ($orientation) {
            // Big-endian TIFF with one IFD entry: Orientation (0x0112), SHORT, 1 value.
            $tiff = "MM\x00\x2A".pack('N', 8).pack('n', 1).pack('nnN', 0x0112, 3, 1).pack('n', $orientation)."\x00\x00".pack('N', 0);
            $app1 = "Exif\x00\x00".$tiff;
            $bytes = "\xFF\xD8\xFF\xE1".pack('n', strlen($app1) + 2).$app1.substr($bytes, 2);
        }

        $file = $this->temp('.jpg');
        file_put_contents($file, $bytes);

        return $file;
    }

    private function temp(string $extension): string
    {
        $base = tempnam(sys_get_temp_dir(), 'img');
        @unlink($base);
        $file = $base.$extension;
        $this->beforeApplicationDestroyed(fn () => @unlink($file));

        return $file;
    }
}
