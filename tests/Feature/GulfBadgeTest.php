<?php

namespace Tests\Feature;

use App\Admin\Commission;
use App\Admin\ProductReview;
use App\Livewire\Admin\ProductForm;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The "وارد الخليج" mark (docs/15-pre-launch.md, part 35, D-474 to D-478). */
class GulfBadgeTest extends TestCase
{
    use MakesOrders;

    private function admin(): void
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_the_admin_marks_a_store_product_and_the_store_shows_it(): void
    {
        $product = Product::query()->visible()->whereHas('merchant', fn ($q) => $q->where('is_owner', true))->orderBy('id')->firstOrFail();
        $this->get('/products/'.$product->id)->assertOk()->assertDontSee('وارد الخليج');

        $this->admin();
        $this->get('/admin/store/products/'.$product->id.'/edit')->assertOk()->assertSee('وارد الخليج');
        Livewire::test(ProductForm::class, ['product' => $product])->assertSet('from_gulf', false)
            ->set('weight', '1')->set('from_gulf', true)->call('save')->assertHasNoErrors();

        $this->assertTrue($product->fresh()->from_gulf);
        $this->assertSame(['لا', 'نعم'], AdminLog::query()->where('action', 'store_product.update')->latest('id')->first()->changes['وارد الخليج']);
        $this->app->forgetScopedInstances();
        $this->get('/products/'.$product->id)->assertOk()->assertSee('class="gulf pdgulf"', false)->assertSee('وارد الخليج');
        $this->get('/products')->assertSee('class="gulf cgulf"', false)->assertSee('<span class="sr"> (وارد الخليج)</span>', false);

        Livewire::test(ProductForm::class, ['product' => $product->fresh()])->assertSet('from_gulf', true)
            ->set('from_gulf', false)->call('save')->assertHasNoErrors();
        $this->assertFalse($product->fresh()->from_gulf);
    }

    public function test_the_merchant_never_sees_or_changes_the_mark(): void
    {
        Storage::fake('public');
        $merchant = $this->taxedMerchant();
        $product = $merchant->products()->sole();
        $this->admin();
        Livewire::test(ProductForm::class, ['product' => $product])->assertSet('merchantProduct', true)
            ->set('newPhotos', [UploadedFile::fake()->image('a.jpg', 300, 300)])->set('from_gulf', true)->call('save')->assertHasNoErrors();
        $this->assertTrue($product->fresh()->from_gulf);

        $this->actingAs(Merchant::query()->find($merchant->id)->users()->sole(), 'merchant');
        Livewire::test(ProductForm::class, ['product' => $product->fresh(), 'forMerchant' => true])
            ->assertDontSee('وارد الخليج')->assertSet('from_gulf', true)
            ->set('from_gulf', false)->set('description', 'وصف جديد')->call('save')->assertHasNoErrors();

        // The merchant's edit waits for review and, once approved, leaves the mark alone.
        $this->admin();
        ProductReview::approveRevision($product->fresh()->pendingRevision()->sole(), Commission::fromInput('percent', '10'));
        $this->assertSame('وصف جديد', $product->fresh()->description);
        $this->assertTrue($product->fresh()->from_gulf);
    }
}
