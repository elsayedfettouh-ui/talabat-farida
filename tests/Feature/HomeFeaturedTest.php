<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Livewire\Admin\HomeProducts;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Product;
use App\Support\HomePicks;
use Livewire\Livewire;
use Tests\TestCase;

/** The featured product the super admin picks for the home page (docs/15-pre-launch.md, part 38, D-491 and D-492). */
class HomeFeaturedTest extends TestCase
{
    private function signIn(): void
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);
    }

    public function test_without_a_pick_the_section_shows_the_product_in_the_file(): void
    {
        $sku = HomePicks::fallbackSku('featured');

        $featured = $this->get('/')->assertOk()->viewData('featured');

        $this->assertTrue($featured->hasVariant($sku));
    }

    public function test_the_picked_product_shows_and_the_section_hides_when_it_stops_showing(): void
    {
        $product = Product::query()->visible()->orderByDesc('id')->firstOrFail();
        HomePicks::save('featured', [$product->id]);

        $this->assertSame($product->id, $this->get('/')->viewData('featured')->id);

        $product->forceFill(['status' => ProductStatus::Suspended])->save();
        $this->app->forgetScopedInstances(); // a new request reads the catalog again
        $this->assertNull($this->get('/')->assertOk()->viewData('featured'));
    }

    public function test_the_admin_picks_one_featured_product(): void
    {
        $this->signIn();
        [$a, $b] = Product::query()->visible()->orderBy('id')->limit(2)->get()->all();

        $this->get('/admin/content/home')->assertOk()->assertSee(__('admin.featured.title'))->assertSee(__('admin.hero.title'));

        Livewire::test(HomeProducts::class, ['kind' => 'featured'])
            ->call('remove', 0)
            ->call('add', $a->id)
            ->call('add', $b->id)
            ->assertSet('ids', [$a->id])
            ->assertSee(__('admin.featured.full'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$a->id], HomePicks::ids('featured'));
        $this->assertNull(HomePicks::ids('hero'), 'The banner keeps its own pick.');
        $this->assertSame(1, AdminLog::where('action', 'content.featured')->count());
    }

    public function test_a_featured_product_that_stopped_showing_is_marked(): void
    {
        $this->signIn();
        $product = Product::query()->visible()->firstOrFail();
        HomePicks::save('featured', [$product->id]);
        $product->forceFill(['status' => ProductStatus::Suspended])->save();

        Livewire::test(HomeProducts::class, ['kind' => 'featured'])->assertSee(__('admin.hero.not_shown'));
    }

    public function test_an_unknown_kind_is_refused(): void
    {
        $this->signIn();

        Livewire::test(HomeProducts::class, ['kind' => 'nothing'])->assertStatus(404);
    }
}
