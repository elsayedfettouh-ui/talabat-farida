<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\ProductPicture;
use Tests\TestCase;

/** Product photos are named after their product, for image search (docs/05-storefront.md, part 9, D-527). */
class PhotoAltTest extends TestCase
{
    public function test_the_card_photo_has_the_product_name_and_screen_readers_hear_it_once(): void
    {
        $product = Product::query()->visible()->orderBy('id')->firstOrFail();
        $product->forceFill(['name' => 'شاشة 24" & حامل'])->save();
        $product->images()->delete();
        $product->images()->create(['path' => 'products/1/photo.webp', 'position' => 0]);
        $photo = ProductPicture::smallUrl('products/1/photo.webp');

        foreach (['/products', '/c/'.$product->category->slug] as $url) {
            $this->app->forgetScopedInstances();
            $html = $this->get($url)->assertOk()->assertSee('<img src="'.$photo.'" alt="شاشة 24&quot; &amp; حامل" loading="lazy">', false)->getContent();
            $this->assertMatchesRegularExpression('#<a class="pic"[^>]*aria-hidden="true">(?:\s|<!--.*?-->)*<img src="'.preg_quote($photo, '#').'"#', $html);
        }
    }

    public function test_the_product_page_numbers_the_photos_after_the_first(): void
    {
        $product = Product::query()->visible()->orderBy('id')->firstOrFail();
        $product->images()->delete();
        $photos = [];
        foreach ([1, 2, 3] as $i) {
            $path = "products/1/photo{$i}.webp";
            $product->images()->create(['path' => $path, 'position' => $i]);
            $photos[$i] = ProductPicture::url($path);
        }

        $this->get('/products/'.$product->id)->assertOk()
            ->assertSee('<img src="'.$photos[1].'" alt="'.$product->name.'" x-show', false)
            ->assertSee('<img src="'.$photos[2].'" alt="'.$product->name.'، صورة 2" x-show', false)
            ->assertSee('<img src="'.$photos[3].'" alt="'.$product->name.'، صورة 3" x-show', false);
    }
}
