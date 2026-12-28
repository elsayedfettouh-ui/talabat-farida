<?php

namespace App\Http\Controllers;

use App\Account\Customer;
use App\Account\Wishlist;
use App\Catalog\Catalog;
use App\Models\WishlistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The wishlist (docs/15-pre-launch.md, part 31, D-465, D-466): the heart on cards and product pages,
 * and the page in the account. Guests go to sign in and come back to the page they were on.
 */
class WishlistController extends Controller
{
    public function toggle(Request $request, Customer $customer, Wishlist $wishlist, int $product): JsonResponse|RedirectResponse
    {
        if (! $customer->check()) {
            $back = $this->back($request) ?? url('/products/'.$product);
            $request->session()->put('url.intended', $back);

            return $request->expectsJson()
                ? response()->json(['login' => route('login')], 401)
                : redirect()->route('login');
        }
        $saved = $wishlist->toggle($product);
        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved, 'message' => __($saved ? 'store.wishlist.added' : 'store.wishlist.removed')]);
        }

        return redirect()->to($this->back($request) ?? route('account.wishlist'))->with('toast', __($saved ? 'store.wishlist.added' : 'store.wishlist.removed'));
    }

    public function index(Customer $customer, Catalog $catalog): View|RedirectResponse
    {
        if (! $customer->check()) {
            return redirect()->guest(route('login'));
        }
        $items = WishlistItem::query()->where('customer_id', $customer->user()->id)->with('product:id,name,name_en,deleted_at')
            ->latest('id')->get()
            ->map(fn (WishlistItem $item) => ['item' => $item, 'product' => $catalog->findById((int) $item->product_id)]);

        return view('pages.account.wishlist', ['items' => $items]);
    }

    /** The page the heart was on, when it is a page of this store. */
    private function back(Request $request): ?string
    {
        $url = $request->headers->get('referer');

        return is_string($url) && str_starts_with($url, url('/').'/') ? $url : null;
    }
}
