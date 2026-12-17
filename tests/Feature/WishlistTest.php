<?php

namespace Tests\Feature;

use App\Admin\EraseCustomer;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Product;
use App\Models\WishlistItem;
use Tests\TestCase;

/** The wishlist (docs/15-pre-launch.md, part 31, D-465, D-466). */
class WishlistTest extends TestCase
{
    private function buyer(): Customer
    {
        $buyer = Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'سارة']);
        $this->actingAs($buyer, 'customer');

        return $buyer;
    }

    private function product(): Product
    {
        return Product::query()->visible()->orderBy('id')->firstOrFail();
    }

    public function test_the_heart_saves_and_removes_a_product(): void
    {
        $buyer = $this->buyer();
        $product = $this->product();

        $this->postJson('/wishlist/'.$product->id)->assertOk()->assertExactJson(['saved' => true, 'message' => 'أُضيف إلى المفضلة']);
        $this->assertSame([$product->id], WishlistItem::query()->where('customer_id', $buyer->id)->pluck('product_id')->all());
        $this->get('/products/'.$product->id)->assertSee('في المفضلة')->assertSee('aria-pressed="true"', false);
        $this->get('/account')->assertSee('المفضلة')->assertSee('(1)');
        $this->get('/account/wishlist')->assertOk()->assertSee($product->name)->assertSee('منتج واحد');

        $this->postJson('/wishlist/'.$product->id)->assertOk()->assertJson(['saved' => false]);
        $this->assertSame(0, WishlistItem::query()->count());
        $this->get('/account/wishlist')->assertSee('لم تحفظ منتجات بعد');
    }

    public function test_without_javascript_the_form_goes_back_to_the_page(): void
    {
        $this->buyer();
        $product = $this->product();
        $page = url('/products/'.$product->id);

        $this->from($page)->post('/wishlist/'.$product->id)->assertRedirect($page)->assertSessionHas('toast', 'أُضيف إلى المفضلة');
        // A page of another site is not followed.
        $this->from('https://example.com/x')->post('/wishlist/'.$product->id)->assertRedirect(route('account.wishlist'));
    }

    public function test_a_guest_signs_in_first_and_comes_back_to_the_page(): void
    {
        $product = $this->product();
        $page = url('/products/'.$product->id);

        $this->from($page)->postJson('/wishlist/'.$product->id)->assertStatus(401)->assertExactJson(['login' => route('login')]);
        $this->assertSame($page, session('url.intended'));
        $this->post('/wishlist/'.$product->id)->assertRedirect(route('login'));
        $this->get('/account/wishlist')->assertRedirect(route('login'));
        $this->assertSame(0, WishlistItem::query()->count());
    }

    public function test_hidden_products_cannot_be_added_and_show_as_unavailable(): void
    {
        $buyer = $this->buyer();
        $product = $this->product();
        $this->postJson('/wishlist/'.$product->id)->assertOk();
        $this->postJson('/wishlist/999999')->assertNotFound();

        $product->delete();
        $this->get('/account/wishlist')->assertOk()->assertSee($product->name)->assertSee('غير متاح')->assertSee('احذف من المفضلة');
        $this->postJson('/wishlist/'.$product->id)->assertOk()->assertJson(['saved' => false]);
        $this->postJson('/wishlist/'.$product->id)->assertNotFound();
        $this->assertSame(0, WishlistItem::query()->where('customer_id', $buyer->id)->count());
    }

    public function test_one_buyer_never_sees_another_buyers_list(): void
    {
        $this->buyer();
        $this->postJson('/wishlist/'.$this->product()->id)->assertOk();

        $other = Customer::query()->forceCreate(['email' => 'mona@example.test', 'google_id' => 'g-2', 'name' => 'منى']);
        $this->actingAs($other, 'customer');
        $this->get('/account/wishlist')->assertSee('لم تحفظ منتجات بعد');
    }

    public function test_erasing_the_buyer_empties_their_list(): void
    {
        $buyer = $this->buyer();
        $this->postJson('/wishlist/'.$this->product()->id)->assertOk();

        $this->actingAs(Admin::query()->create(['email' => 'boss@example.test', 'name' => 'المدير', 'password' => 'secret123']), 'admin');
        EraseCustomer::run($buyer);

        $this->assertSame(0, WishlistItem::query()->count());
    }
}
