<?php

namespace Tests\Feature;

use App\Admin\EraseCustomer;
use App\Enums\MerchantOrderStatus as S;
use App\Livewire\Admin\Ratings as AdminRatings;
use App\Livewire\ShipmentAfterSale;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\MerchantOrder;
use App\Models\ProductRating;
use App\Notifications\Inbox;
use App\Orders\Ratings;
use App\Orders\Transitions;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** Buyers' product ratings (docs/15-pre-launch.md, part 30, D-461 to D-464). */
class RatingsTest extends TestCase
{
    use MakesOrders;

    private function admin(): Admin
    {
        $admin = Admin::query()->firstWhere('email', 'boss@example.test') ?? Admin::createPrimary(['name' => 'المدير', 'email' => 'boss@example.test', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->withSession(['admin.seen' => now()->getTimestamp()]);

        return $admin;
    }

    private function delivered(?int $customerId = null): MerchantOrder
    {
        $part = $this->placeOrder(['TF-POT' => 1], customerId: $customerId)->merchantOrders->sole();
        $this->ready($part);
        $this->admin();
        app(Transitions::class)->move($part->fresh(), S::Ready, S::Shipped, Transitions::ADMIN);
        app(Transitions::class)->move($part->fresh(), S::Shipped, S::Delivered, Transitions::ADMIN);

        return $part->fresh('items', 'order');
    }

    private function rate(MerchantOrder $part, int $stars, string $comment = ''): Testable
    {
        return Livewire::test(ShipmentAfterSale::class, ['number' => $part->order->number, 'partId' => $part->id])
            ->call('rate', $part->items->first()->id)->set('stars', $stars)->set('comment', $comment)->call('sendRating');
    }

    /** @return array<string, mixed> */
    private function schema(int $productId): array
    {
        $html = $this->get('/products/'.$productId)->assertOk()->getContent();
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_a_buyer_rates_a_delivered_product_and_it_waits_for_review(): void
    {
        $this->taxedMerchant();
        $part = $this->delivered();

        $this->get('/track/'.$part->order->number)->assertSee('قيّم «قدر كبير»');
        $this->rate($part, 4, 'ممتاز وتقيل')->assertHasNoErrors()->assertDispatched('toast');

        $rating = ProductRating::query()->sole();
        $this->assertSame([4, 'ممتاز وتقيل', 'سارة', ProductRating::PENDING], [$rating->stars, $rating->comment, $rating->name, $rating->status]);
        $this->assertSame('notifications.admin.new_rating', Inbox::of(Admin::query()->first())->first()->data['key']);
        $this->get('/track/'.$part->order->number)->assertSee('قيد المراجعة')->assertDontSee('قيّم «قدر كبير»');
        $this->get('/products/'.$rating->product_id)->assertDontSee('تقييمات المشترين')->assertDontSee('ممتاز وتقيل');
        $this->assertArrayNotHasKey('aggregateRating', $this->schema($rating->product_id));

        // One rating per order line.
        $this->rate($part, 5)->assertHasErrors('rating');
    }

    public function test_only_delivered_lines_with_one_to_five_stars(): void
    {
        $this->taxedMerchant();
        // Orders first: one placed after a page request in a test is not remembered by this browser.
        $part = $this->delivered();
        $open = $this->placeOrder(['TF-POT' => 1])->merchantOrders->sole()->load('items', 'order');
        $this->get('/track/'.$open->order->number)->assertDontSee('قيّم');
        Livewire::test(ShipmentAfterSale::class, ['number' => $open->order->number, 'partId' => $open->id])->assertDontSee('قيّم');

        $this->rate($part, 0)->assertHasErrors('stars');
        $this->rate($part, 6)->assertHasErrors('stars');
        $this->assertSame(0, ProductRating::query()->count());
    }

    public function test_approved_ratings_show_on_the_page_the_card_and_for_google(): void
    {
        $this->taxedMerchant();
        foreach ([4, 4, 5] as $stars) {
            $this->rate($this->delivered(), $stars, $stars === 5 ? 'جودة عالية' : '');
        }
        $ids = ProductRating::query()->pluck('id');
        $productId = ProductRating::query()->first()->product_id;

        $this->admin();
        foreach ($ids as $id) {
            Livewire::test(AdminRatings::class)->call('approve', $id)->assertDispatched('toast');
        }

        $this->get('/products/'.$productId)->assertOk()
            ->assertSee('تقييمات المشترين')->assertSee('<p dir="auto">جودة عالية</p>', false)->assertSee('اشترى المنتج')->assertSee('سارة')
            ->assertSee('التقييم 4.3 من 5، من 3 تقييمات')->assertDontSee('بيت القدور');
        $this->get('/products')->assertSee('التقييم 4.3 من 5، من 3 تقييمات');
        $this->assertSame(['@type' => 'AggregateRating', 'ratingValue' => '4.3', 'reviewCount' => 3, 'bestRating' => 5, 'worstRating' => 1],
            $this->schema($productId)['aggregateRating']);

        // A rejected one leaves the page and the average.
        Livewire::test(AdminRatings::class)->call('reject', ProductRating::query()->where('stars', 5)->value('id'));
        $this->app->forgetScopedInstances(); // a new request reads the catalog again
        $this->get('/products/'.$productId)->assertDontSee('جودة عالية')->assertSee('التقييم 4.0 من 5، من تقييمين');
    }

    public function test_averages_round_to_one_decimal_without_floats(): void
    {
        $this->assertSame(['4.5', '4.3', '1.0', '3.7'], [Ratings::format(45), Ratings::format(43), Ratings::format(10), Ratings::format(37)]);
        $this->taxedMerchant();
        foreach ([5, 4, 2] as $stars) {
            $this->rate($this->delivered(), $stars);
        }
        ProductRating::query()->update(['status' => ProductRating::APPROVED]);
        $this->assertSame([3, 37], array_values(Ratings::summary())[0], '11 / 3 = 3.67');
    }

    public function test_erasing_the_buyer_takes_the_name_off_their_ratings(): void
    {
        $this->taxedMerchant();
        $buyer = Customer::query()->forceCreate(['email' => 'sara@example.test', 'google_id' => 'g-1', 'name' => 'سارة']);
        $this->rate($this->delivered($buyer->id), 5, 'حلو');

        EraseCustomer::run($buyer);

        $this->assertSame([null, 'حلو'], [ProductRating::query()->sole()->name, ProductRating::query()->sole()->comment]);
    }
}
