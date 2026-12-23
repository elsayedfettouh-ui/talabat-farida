<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Livewire\Admin\HomeProducts;
use App\Models\Admin;
use App\Models\AdminLog;
use App\Models\Product;
use App\Support\HomePicks;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The home banner with several products the super admin picks (docs/15-pre-launch.md, part 37, D-484 to D-490). */
class HomeHeroTest extends TestCase
{
    use MakesOrders;

    private function signIn(): Admin
    {
        $admin = Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    /** @return list<Product> The first demo products shown in the store, newest last. */
    private function products(int $count): array
    {
        return Product::query()->visible()->orderBy('id')->limit($count)->get()->all();
    }

    private function banner(string $html): string
    {
        $this->assertSame(1, preg_match('~<section class="wrap ch".*?</section>~s', $html, $m));

        return $m[0];
    }

    public function test_without_a_pick_the_banner_shows_the_product_in_the_file(): void
    {
        $home = require resource_path('mock/home.php');
        $product = Product::whereHas('variants', fn ($q) => $q->where('sku', $home['hero']))->sole();

        $banner = $this->banner($this->get('/')->assertOk()->getContent());

        $this->assertStringContainsString(e($product->name), $banner);
        $this->assertStringNotContainsString('data-hero', $banner);
        $this->assertStringNotContainsString('ch-dot', $banner);
    }

    public function test_the_banner_shows_the_picked_products_in_order_and_skips_a_hidden_one(): void
    {
        [$a, $b, $c] = $this->products(3);
        HomePicks::save('hero', [$c->id, $a->id, $b->id]);
        $b->forceFill(['status' => ProductStatus::Suspended])->save();

        $banner = $this->banner($this->get('/')->assertOk()->getContent());

        $this->assertStringContainsString('data-hero data-seconds="6"', $banner);
        $this->assertLessThan(strpos($banner, e($a->name)), strpos($banner, e($c->name)));
        $this->assertStringNotContainsString(e($b->name), $banner);
        $this->assertSame(2, substr_count($banner, 'class="ch-dot"'));
        $this->assertSame(2, substr_count($banner, 'class="ch-slide')); // the demo products have drawings, not photos
        $this->assertSame(1, substr_count($banner, ' inert'), 'Only the second tag waits, out of reach.');
        $this->assertStringContainsString('data-hero-toggle', $banner);
    }

    public function test_one_picked_product_keeps_the_banner_still(): void
    {
        [$a] = $this->products(1);
        HomePicks::save('hero', [$a->id]);

        $banner = $this->banner($this->get('/')->getContent());

        $this->assertStringContainsString(e($a->name), $banner);
        $this->assertStringNotContainsString('data-hero', $banner);
    }

    public function test_the_admin_picks_orders_and_saves_the_banner_products(): void
    {
        $this->signIn();
        [$a, $b, $c] = $this->products(3);

        $this->get('/admin/content/home')->assertOk()->assertSee(__('admin.hero.title'));

        $form = Livewire::test(HomeProducts::class, ['kind' => 'hero'])
            ->set('ids', [])
            ->set('q', $b->name)
            ->assertSee($b->name)
            ->call('add', $b->id)
            ->call('add', $a->id)
            ->call('add', $c->id)
            ->call('move', 2, -1)
            ->call('remove', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$c->id, $a->id], HomePicks::ids('hero'));
        $log = AdminLog::where('action', 'content.hero')->sole();
        $this->assertStringContainsString($c->name, json_encode($log->changes, JSON_UNESCAPED_UNICODE));

        $form->set('ids', [])->call('save')->assertHasErrors(['ids']);
        $this->assertSame([$c->id, $a->id], HomePicks::ids('hero'));
    }

    public function test_the_picker_takes_five_shown_products_at_most(): void
    {
        $this->signIn();
        $products = $this->products(6);
        $hidden = $products[5];
        $hidden->forceFill(['status' => ProductStatus::Suspended])->save();

        $form = Livewire::test(HomeProducts::class, ['kind' => 'hero'])->set('ids', []);
        $form->call('add', $hidden->id)->assertSet('ids', []);
        foreach (array_slice($products, 0, 5) as $p) {
            $form->call('add', $p->id);
        }
        $form->assertCount('ids', 5)->assertSee(__('admin.hero.full', ['n' => 5]));
    }

    public function test_a_picked_product_that_stopped_showing_is_marked(): void
    {
        $this->signIn();
        [$a, $b] = $this->products(2);
        HomePicks::save('hero', [$a->id, $b->id]);
        $b->forceFill(['status' => ProductStatus::Suspended])->save();

        Livewire::test(HomeProducts::class, ['kind' => 'hero'])->assertSet('ids', [$a->id, $b->id])->assertSee(__('admin.hero.not_shown'));
    }

    public function test_only_the_super_admin_opens_the_picker(): void
    {
        $this->get('/admin/content/home')->assertRedirect();

        $merchant = $this->taxedMerchant();
        $this->actingAs($merchant->users()->sole(), 'merchant')->get('/admin/content/home')->assertRedirect(route('login'));
    }
}
