<?php

namespace Tests\Feature;

use App\Content\Content;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Tests\TestCase;

/** The home page sections do not repeat products (D-304, docs/17-redesign.md, F6). */
class HomeSectionsTest extends TestCase
{
    private function skus(array $products): array
    {
        return array_map(fn ($p) => $p->sku, $products);
    }

    /** Newer products in another category, so some kitchen products fall out of "new". */
    private function addNewerProducts(int $count): void
    {
        $owner = Merchant::where('is_owner', true)->firstOrFail();
        $category = Category::where('slug', 'clean')->firstOrFail();
        foreach (range(1, $count) as $n) {
            $product = new Product(['category_id' => $category->id, 'name' => "منتج تجربة {$n}", 'description' => 'للتجربة']);
            $product->merchant()->associate($owner);
            $product->forceFill(['status' => ProductStatus::Approved, 'approved_at' => now()->addMinutes($n), 'created_at' => now()->addMinutes($n)])->save();
            $product->variants()->create(['sku' => "TST-NEW-{$n}", 'price' => '10.000', 'qty' => 5]);
        }
    }

    public function test_the_category_section_skips_the_newest_products(): void
    {
        $this->addNewerProducts(4);
        $page = $this->get('/')->assertOk();
        $newest = $this->skus($page->viewData('newest'));
        $essentials = $this->skus($page->viewData('essentials'));

        $this->assertNotEmpty($newest);
        $this->assertNotEmpty($essentials);
        $this->assertSame([], array_values(array_intersect($newest, $essentials)));
        $page->assertSee(Content::field('home', 'essentials'));
    }

    public function test_the_category_section_hides_when_every_product_is_already_shown(): void
    {
        $newest = $this->skus($this->get('/')->viewData('newest'));
        $category = require resource_path('mock/home.php');

        // Hide every product of that category that "new" does not show.
        Product::whereHas('category', fn ($q) => $q->where('slug', $category['essentials']))
            ->whereDoesntHave('variants', fn ($q) => $q->whereIn('sku', $newest))
            ->get()->each(fn ($p) => $p->forceFill(['status' => ProductStatus::Suspended])->save());

        $page = $this->get('/')->assertOk();
        $this->assertSame([], $page->viewData('essentials'));
        $page->assertDontSee(Content::field('home', 'essentials'));
    }
}
