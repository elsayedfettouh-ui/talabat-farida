<?php

namespace Tests\Feature;

use App\Models\MerchantUser;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The logo in every place and the tab icon (docs/05-storefront.md, part 11, D-210 to D-214). */
class BrandTest extends TestCase
{
    use MakesOrders;

    private const ICONS = ['/favicon.ico" sizes="any"', 'brand/favicon-32.png', 'brand/apple-touch-icon.png'];

    public function test_the_files_are_there_at_their_sizes(): void
    {
        $sizes = [
            'brand/mark.png' => [208, 120],
            'brand/mark-light.png' => [208, 120],
            'brand/logo.png' => [480, 337],
            'brand/favicon-32.png' => [32, 32],
            'brand/apple-touch-icon.png' => [180, 180],
        ];
        foreach ($sizes as $file => $size) {
            $this->assertFileExists(public_path($file));
            $this->assertSame($size, array_slice(getimagesize(public_path($file)), 0, 2), $file);
        }
        // An .ico with three images (16, 32 and 48), not Laravel's default.
        $ico = file_get_contents(public_path('favicon.ico'));
        $this->assertSame([0, 1, 3], array_values(unpack('v3', $ico)));
    }

    public function test_store_pages_show_the_logo_the_light_footer_and_the_icons(): void
    {
        $page = $this->get('/')->assertOk()
            ->assertSee('brand/mark.png', false)
            ->assertSee('brand/mark-light.png', false)
            ->assertDontSee('Unique Orders');
        foreach (self::ICONS as $icon) {
            $page->assertSee($icon, false);
        }

        $this->get('/login')->assertOk()->assertSee('brand/logo.png', false)->assertSee('alt="طلبات فريدة"', false);
    }

    public function test_panels_and_the_print_page_show_the_logo(): void
    {
        $merchant = $this->taxedMerchant();
        Auth::guard('merchant')->login(MerchantUser::query()->where('merchant_id', $merchant->id)->firstOrFail());
        $this->get('/merchant')->assertOk()->assertSee('brand/mark.png', false)->assertSee('brand/favicon-32.png', false);

        $this->placeOrder(['TF-POT' => 1]);
        $this->get('/orders/1001/print')->assertOk()->assertSee('brand/logo.png', false)->assertSee('brand/apple-touch-icon.png', false);
    }
}
