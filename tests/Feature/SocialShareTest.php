<?php

namespace Tests\Feature;

use App\Admin\OwnerStore;
use App\Enums\ProductStatus;
use App\Livewire\Admin\Settings;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Support\ProductImages;
use App\Support\ShareImage;
use App\Support\WhatsApp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Link previews on social apps, the WhatsApp number and the account links (docs/15-pre-launch.md, part 16). */
class SocialShareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_a_product_shares_its_name_price_and_jpg_photo(): void
    {
        $product = $this->ownerProduct();
        $path = ProductImages::store($this->jpeg(2000, 1500), 'jpg', $product->id);
        $product->images()->create(['path' => $path, 'position' => 0]);
        $jpg = Storage::disk('public')->url(ProductImages::share($path));

        $this->page('/products/'.$product->id)
            ->assertSee('<meta property="og:title" content="إبريق شاي">', false)
            ->assertSee('<meta property="og:description" content="50.00 ج.م · إبريق للتجربة">', false)
            ->assertSee('<meta property="og:image" content="'.$jpg.'">', false)
            ->assertSee('<meta property="og:image:type" content="image/jpeg">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="900">', false)
            ->assertSee('<meta property="og:url" content="'.url('/products/'.$product->id).'">', false)
            ->assertSee('<meta property="og:site_name" content="طلبات فريدة">', false)
            ->assertSee('<meta property="og:locale" content="ar_EG">', false)
            ->assertDontSee('twitter:card', false);
    }

    public function test_a_long_description_is_cut_and_a_product_without_a_real_photo_shares_the_store_picture(): void
    {
        $product = $this->ownerProduct(str_repeat('وصف طويل ', 40));

        $response = $this->page('/products/'.$product->id)
            ->assertSee('<meta property="og:image" content="'.asset('brand/share.jpg').'">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false);
        preg_match('/<meta property="og:description" content="([^"]+)">/u', $response->getContent(), $m);
        $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($m[1])));
        $this->assertStringEndsWith('…', html_entity_decode($m[1]));
        $this->assertStringStartsWith('50.00 ج.م · وصف طويل', html_entity_decode($m[1]));
    }

    public function test_store_pages_have_tags_and_private_pages_do_not(): void
    {
        $category = Category::first();
        $this->page('/')->assertSee('<meta property="og:title" content="طلبات فريدة | أجهزة مطبخ ومنزل من فيليبس ونيوتريكوك وكينوود">', false);
        $this->page('/products')->assertSee('<meta property="og:image" content="'.asset('brand/share.jpg').'">', false);
        $this->page('/c/'.$category->slug)->assertSee('<meta property="og:title" content="'.e($category->name).'">', false);
        $this->page('/contact')->assertSee('<meta property="og:title" content="تواصل معنا">', false);

        foreach (['/cart', '/search?q=قدر', '/track', '/login'] as $url) {
            $this->app->forgetScopedInstances();
            $this->assertStringNotContainsString('og:', $this->get($url)->getContent(), $url);
        }
    }

    public function test_the_jpg_copy_is_deleted_with_the_photo_and_the_command_makes_missing_ones(): void
    {
        $product = $this->ownerProduct();
        $path = ProductImages::store($this->jpeg(900, 900), 'jpg', $product->id);
        $product->images()->create(['path' => $path, 'position' => 0]);
        Storage::disk('public')->delete(ProductImages::share($path));

        $this->artisan('products:images')->expectsOutput('حُوّلت: 1، وتُركت لأنها محوّلة: 0، وفشلت: 0.')->assertSuccessful();
        $this->assertSame([900, 900, IMAGETYPE_JPEG], array_slice(getimagesize(Storage::disk('public')->path(ProductImages::share($path))), 0, 3));
        $this->artisan('products:images')->expectsOutput('حُوّلت: 0، وتُركت لأنها محوّلة: 1، وفشلت: 0.')->assertSuccessful();

        ProductImages::delete([$path]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_the_admin_uploads_a_store_picture_and_goes_back_to_the_default(): void
    {
        $this->signIn();
        $test = Livewire::test(Settings::class)
            ->set('shareUpload', UploadedFile::fake()->create('big.jpg', 5121, 'image/jpeg'))
            ->call('saveShareImage')->assertHasErrors('shareUpload')->assertSee('الصورة أكبر من 5 ميجابايت.')
            ->set('shareUpload', UploadedFile::fake()->image('square.png', 800, 800))
            ->call('saveShareImage')->assertHasNoErrors();

        $first = Setting::read(ShareImage::KEY);
        $this->assertMatchesRegularExpression('#^share/[A-Za-z0-9]{40}\.jpg$#', $first);
        // Fitted inside 1200×630 without cropping: the square sits in the middle on the light ground.
        $image = imagecreatefromstring(Storage::disk('public')->get($first));
        $this->assertSame([1200, 630], [imagesx($image), imagesy($image)]);
        $this->assertTrue($this->near(imagecolorat($image, 100, 315), 0xF8FAFC));
        $this->assertFalse($this->near(imagecolorat($image, 600, 315), 0xF8FAFC));
        $this->page('/')->assertSee('<meta property="og:image" content="'.Storage::disk('public')->url($first).'">', false);

        $test->set('shareUpload', UploadedFile::fake()->image('wide.jpg', 2400, 1260))->call('saveShareImage')->assertHasNoErrors();
        Storage::disk('public')->assertMissing($first);
        $this->assertCount(1, Storage::disk('public')->allFiles('share'));

        $test->call('resetShareImage');
        $this->assertNull(Setting::read(ShareImage::KEY));
        $this->assertSame([], Storage::disk('public')->allFiles('share'));
        $this->page('/')->assertSee('<meta property="og:image" content="'.asset('brand/share.jpg').'">', false);
        $this->assertSame(3, AdminLog::query()->where('action', 'settings.update')->count());
    }

    public function test_the_whatsapp_number_can_be_egyptian_or_international(): void
    {
        $this->signIn();
        $test = Livewire::test(Settings::class);
        foreach (['966501234567', '+12', '+0966501234567', '0101234567', 'wa.me/201012345678'] as $bad) {
            $test->set('contact_whatsapp', $bad)->call('save')->assertHasErrors(['contact_whatsapp'])->assertSee(__('admin.settings.contact_whatsapp_invalid'));
        }
        $test->set('contact_whatsapp', '+٩٦٦ 50-123 4567')->call('save')->assertHasNoErrors();
        $this->assertSame('+966501234567', Setting::read('contact_whatsapp'));

        $this->page('/contact')->assertSee('href="https://wa.me/966501234567"', false)->assertSee('>+966501234567</a>', false);
        $this->assertSame('https://wa.me/201012345678', WhatsApp::link('01012345678'));
        $this->assertNull(WhatsApp::link(null));
    }

    public function test_account_links_must_point_at_their_site_and_show_in_the_footer(): void
    {
        $this->signIn();
        Setting::write('contact_whatsapp', null);
        $this->assertStringNotContainsString('class="socials"', $this->page('/')->getContent());

        $test = Livewire::test(Settings::class)
            ->set('social_facebook', 'https://www.instagram.com/talabat.farida')
            ->set('social_instagram', 'http://instagram.com/talabat.farida')
            ->set('social_tiktok', 'https://tiktok.com.evil.test/@x')
            ->call('save')->assertHasErrors(['social_facebook', 'social_instagram', 'social_tiktok'])
            ->assertSee('يجب أن يبدأ الرابط بـ https:// ويكون من facebook.com.');

        $test->set('social_facebook', '')->set('social_instagram', ' https://www.instagram.com/talabat.farida ')->set('social_tiktok', 'https://m.tiktok.com/@talabat.farida')
            ->set('contact_whatsapp', '01012345678')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('https://www.instagram.com/talabat.farida', Setting::read('social_instagram'));
        $this->assertArrayHasKey(__('admin.settings.social_instagram'), AdminLog::query()->where('action', 'settings.update')->sole()->changes);

        $html = $this->page('/')->getContent();
        $this->assertStringContainsString('href="https://wa.me/201012345678" target="_blank" rel="noopener" aria-label="تواصل معنا على واتساب"', $html);
        $this->assertStringContainsString('href="https://www.instagram.com/talabat.farida" target="_blank" rel="noopener" aria-label="حسابنا على انستجرام"', $html);
        $this->assertStringContainsString('aria-label="حسابنا على تيك توك"', $html);
        $this->assertStringNotContainsString('حسابنا على فيسبوك', $html);
        $this->assertLessThan(strpos($html, 'حسابنا على انستجرام'), strpos($html, 'تواصل معنا على واتساب'));
    }

    /** Two colours within a few steps of each other, as JPG shifts them a little. */
    private function near(int $a, int $b): bool
    {
        foreach ([16, 8, 0] as $shift) {
            if (abs((($a >> $shift) & 0xFF) - (($b >> $shift) & 0xFF)) > 4) {
                return false;
            }
        }

        return true;
    }

    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    private function ownerProduct(string $description = 'إبريق للتجربة'): Product
    {
        $product = new Product(['category_id' => Category::first()->id, 'name' => 'إبريق شاي', 'description' => $description]);
        $product->merchant()->associate(OwnerStore::get());
        $product->forceFill(['status' => ProductStatus::Approved])->save();
        $product->variants()->create(['sku' => 'TF-0500', 'price' => '50.000', 'qty' => 5]);

        return $product;
    }

    /** A store page read fresh, as a new request would (the catalog is per request). */
    private function page(string $url)
    {
        $this->app->forgetScopedInstances();

        return $this->get($url)->assertOk();
    }

    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, intdiv($width, 2), $height, imagecolorallocate($image, 20, 90, 200));
        $base = tempnam(sys_get_temp_dir(), 'img');
        @unlink($base);
        $file = $base.'.jpg';
        imagejpeg($image, $file, 85);
        $this->beforeApplicationDestroyed(fn () => @unlink($file));

        return $file;
    }
}
