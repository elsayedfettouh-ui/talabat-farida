<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ContentPreviewController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\ScreenController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutDoneController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\Merchant\ExportController as MerchantExports;
use App\Http\Controllers\Merchant\MerchantController;
use App\Http\Controllers\Merchant\ScreenController as MerchantScreens;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SpecialRequestController;
use App\Http\Controllers\TrackController;
use App\Http\Controllers\WishlistController;
use App\Http\Middleware\AdminCan;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureAdminReady;
use App\Http\Middleware\EnsureMerchantReady;
use App\Http\Middleware\MerchantCan;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ListingController::class, 'all'])->name('products');
Route::get('/products/{key}', ProductController::class)->name('product');
Route::get('/search', SearchController::class)->name('search');
Route::view('/cart', 'pages.cart')->name('cart');
Route::get('/checkout', CheckoutController::class)->name('checkout');
Route::get('/checkout/done', CheckoutDoneController::class)->name('checkout.done');
Route::get('/login', [AccountController::class, 'login'])->name('login');
Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
// Buyer sign-in with Google (docs/14-egypt.md, part 2).
Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
Route::get('/account', [AccountController::class, 'index'])->name('account');
// The wishlist (docs/15-pre-launch.md, part 31).
Route::get('/account/wishlist', [WishlistController::class, 'index'])->name('account.wishlist');
Route::post('/wishlist/{product}', [WishlistController::class, 'toggle'])->whereNumber('product')->middleware('throttle:60,1')->name('wishlist.toggle');
Route::get('/account/orders/{no}', [AccountController::class, 'order'])->where('no', '[0-9]{1,12}')->name('account.order');
// In-site notifications of each area (docs/15-pre-launch.md, part 9).
Route::get('/account/notifications', [NotificationController::class, 'index'])->defaults('area', 'account')->name('account.notifications');
Route::get('/account/notifications/{id}', [NotificationController::class, 'open'])->defaults('area', 'account')->name('account.notifications.open');
Route::get('/track/{no?}', TrackController::class)->where('no', '[0-9]{1,12}')->name('track');
// "Order from the Gulf" (docs/15-pre-launch.md, part 58).
Route::get('/request', [SpecialRequestController::class, 'create'])->name('request');
Route::get('/request/{no}', [SpecialRequestController::class, 'show'])->where('no', '[0-9]{1,12}')->name('request.show');
Route::get('/orders/{no}/print', [TrackController::class, 'print'])->where('no', '[0-9]{1,12}')->name('order.print');
foreach (InfoController::PAGES as $page) {
    Route::get('/'.$page, InfoController::class)->defaults('page', $page)->name('info.'.$page);
}
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/c/{slug}', [ListingController::class, 'category'])->name('category');

// Merchant sign-in, sign-up and status (docs/12-accounts.md, part 2).
Route::prefix('merchant')->name('merchant.')->group(function () {
    // The terms of sale, open to anyone: a merchant reads them before signing up (docs/15-pre-launch.md, part 10.3).
    Route::view('/terms', 'panel.merchant.terms')->name('terms');

    Route::middleware('guest:merchant')->group(function () {
        // Merchants sign in on the one sign-in page (docs/12-accounts.md, part 9, D-193).
        Route::redirect('/login', '/login')->name('login');
        Route::view('/register', 'panel.merchant.page', ['title' => 'panel.merchant.register_title', 'component' => 'merchant.register'])->name('register');
        // A forgotten password: a link by email, valid 60 minutes (docs/14-egypt.md, part 3).
        Route::view('/forgot-password', 'panel.merchant.page', ['title' => 'panel.merchant.reset.forgot_title', 'component' => 'merchant.forgot-password'])->name('password.request');
        Route::get('/reset-password/{token}', [MerchantController::class, 'reset'])->name('password.reset');
    });

    // auth.session signs staff out when their password is reset (docs/13-merchant.md, part 6).
    Route::middleware(['auth:merchant', 'auth.session', EnsureMerchantReady::class])->group(function () {
        Route::get('/status', [MerchantController::class, 'status'])->name('status');
        Route::get('/status/edit', [MerchantController::class, 'edit'])->name('status.edit');
        Route::view('/password', 'panel.merchant.page', ['title' => 'panel.merchant.password_title', 'component' => 'merchant.password'])->name('password');

        // The merchant panel (docs/13-merchant.md, part 2).
        Route::get('/', [MerchantScreens::class, 'home'])->name('home');
        Route::get('/account', [MerchantScreens::class, 'account'])->name('account');
        Route::get('/notifications', [NotificationController::class, 'index'])->defaults('area', 'merchant')->name('notifications');
        Route::get('/notifications/{id}', [NotificationController::class, 'open'])->defaults('area', 'merchant')->name('notifications.open');
        Route::middleware(MerchantCan::class.':products')->group(function () {
            Route::get('/products', [MerchantScreens::class, 'products'])->name('products');
            Route::get('/products/create', [MerchantScreens::class, 'productCreate'])->name('products.create');
            Route::get('/products/{product}', [MerchantScreens::class, 'product'])->whereNumber('product')->name('products.show');
            Route::get('/products/{product}/edit', [MerchantScreens::class, 'productEdit'])->whereNumber('product')->name('products.edit');
            // The item card of this store's variants (docs/16-reports.md, part 5.4).
            Route::get('/stock/{variant}', [MerchantScreens::class, 'stock'])->whereNumber('variant')->name('stock');
            Route::get('/stock/{variant}/export', [MerchantExports::class, 'stock'])->whereNumber('variant')->name('stock.export');
        });
        // Orders and the report (docs/06-orders.md, part 10).
        Route::middleware(MerchantCan::class.':orders')->group(function () {
            Route::get('/orders', [MerchantScreens::class, 'orders'])->name('orders');
            Route::get('/orders/{number}', [MerchantScreens::class, 'order'])->whereNumber('number')->name('orders.show');
            Route::get('/orders/{number}/print', [MerchantScreens::class, 'orderPrint'])->whereNumber('number')->name('orders.print');
        });
        Route::get('/reports', [MerchantScreens::class, 'reports'])->middleware(MerchantCan::class.':reports')->name('reports');
        Route::get('/payouts', [MerchantScreens::class, 'payouts'])->middleware(MerchantCan::class.':reports')->name('payouts');
        Route::middleware(MerchantCan::class.':reports')->group(function () {
            Route::get('/reports/export', [MerchantExports::class, 'sales'])->name('reports.export');
            Route::get('/payouts/export', [MerchantExports::class, 'statement'])->name('payouts.export');
            Route::get('/low-stock', [MerchantScreens::class, 'lowStock'])->name('low-stock');
            Route::get('/low-stock/export', [MerchantExports::class, 'lowStock'])->name('low-stock.export');
        });
        Route::middleware(MerchantCan::class.':store')->group(function () {
            Route::get('/store', [MerchantScreens::class, 'store'])->name('store');
            Route::get('/store/changes', [MerchantScreens::class, 'storeChanges'])->name('store.changes');
            // Its own shipping prices (docs/14-egypt.md, part 5.1, D-511).
            Route::get('/shipping', [MerchantScreens::class, 'shipping'])->name('shipping');
        });
        Route::middleware(MerchantCan::class.':primary')->group(function () {
            Route::get('/staff', [MerchantScreens::class, 'staff'])->name('staff');
            Route::get('/staff/create', [MerchantScreens::class, 'staffCreate'])->name('staff.create');
            Route::get('/staff/{staff}/edit', [MerchantScreens::class, 'staffEdit'])->whereNumber('staff')->name('staff.edit');
        });
    });
    Route::post('/logout', [MerchantController::class, 'logout'])->middleware('auth:merchant')->name('logout');
});

// Super admin sign-in with a second step (docs/12-accounts.md, part 6).
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        // Everyone signs in from /login (docs/12-accounts.md, part 9.1, D-202).
        Route::redirect('/login', '/login')->name('login');
        Route::get('/two-factor/setup', [AdminController::class, 'setup'])->name('two-factor.setup');
        Route::get('/two-factor', [AdminController::class, 'challenge'])->name('two-factor');
    });

    // Panel screens (docs/08-admin.md, part 2). auth.session signs a staff account out when its password
    // is reset. AdminCan names the permission of each page, "primary" for the super admin only (part 6.1, D-509).
    Route::middleware(['auth:admin', 'auth.session', AdminIdleTimeout::class, EnsureAdminReady::class])->group(function () {
        Route::get('/', [ScreenController::class, 'home'])->name('home');
        Route::get('/password', [AdminController::class, 'password'])->name('password');
        Route::get('/notifications', [NotificationController::class, 'index'])->defaults('area', 'admin')->name('notifications');
        Route::get('/notifications/{id}', [NotificationController::class, 'open'])->defaults('area', 'admin')->name('notifications.open');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');

        Route::middleware(AdminCan::class.':orders')->group(function () {
            Route::get('/orders', [ScreenController::class, 'orders'])->name('orders');
            Route::get('/orders/{order:number}', [ScreenController::class, 'order'])->whereNumber('order')->name('orders.show');
            Route::get('/orders/{order:number}/print', [ScreenController::class, 'orderPrint'])->whereNumber('order')->name('orders.print');
            // Buyers' return requests (docs/15-pre-launch.md, part 29).
            Route::get('/returns', [ScreenController::class, 'returns'])->name('returns');
            // What buyers asked the store to bring from the Gulf (docs/15-pre-launch.md, part 58).
            Route::get('/requests', [ScreenController::class, 'requests'])->name('requests');
            Route::get('/requests/{request:number}', [ScreenController::class, 'request'])->whereNumber('request')->name('requests.show');
            Route::get('/requests/{request:number}/photo', [ScreenController::class, 'requestPhoto'])->whereNumber('request')->name('requests.photo');
        });

        // Reports, statements and item cards (docs/16-reports.md).
        Route::middleware(AdminCan::class.':money')->group(function () {
            Route::get('/reports', [ScreenController::class, 'reports'])->name('reports');
            Route::get('/reports/export', [ExportController::class, 'sales'])->name('reports.export');
            Route::get('/payouts', [ScreenController::class, 'payouts'])->name('payouts');
            Route::get('/payouts/{merchant}', [ScreenController::class, 'payout'])->whereNumber('merchant')->name('payouts.show');
            Route::get('/payouts/{merchant}/export', [ExportController::class, 'statement'])->whereNumber('merchant')->name('payouts.export');
        });

        // The item card asks for "store" or "review", by whose product it is (StockCard::allow()).
        Route::get('/stock/{variant}', [ScreenController::class, 'stock'])->whereNumber('variant')->name('stock');
        Route::get('/stock/{variant}/export', [ExportController::class, 'stock'])->whereNumber('variant')->name('stock.export');

        Route::middleware(AdminCan::class.':store')->group(function () {
            Route::get('/store/products', [ScreenController::class, 'storeProducts'])->name('store.products');
            Route::get('/store/products/create', [ScreenController::class, 'storeCreate'])->name('store.products.create');
            Route::get('/store/products/{product}/edit', [ScreenController::class, 'storeEdit'])->name('store.products.edit');
            Route::get('/categories', [ScreenController::class, 'categories'])->name('categories');
            Route::get('/low-stock', [ScreenController::class, 'lowStock'])->name('low-stock');
            Route::get('/low-stock/export', [ExportController::class, 'lowStock'])->name('low-stock.export');
            // Excel sheets (docs/15-pre-launch.md, part 11).
            Route::get('/import', [ScreenController::class, 'import'])->name('import');
            Route::get('/import/{type}', [ScreenController::class, 'importSheet'])->name('import.download');
        });

        Route::middleware(AdminCan::class.':review')->group(function () {
            Route::get('/merchants', [ScreenController::class, 'merchants'])->name('merchants');
            Route::get('/merchants/{merchant}', [ScreenController::class, 'merchant'])->name('merchants.show');
            Route::get('/merchants/{merchant}/documents/{type}', [ScreenController::class, 'document'])->name('merchants.document');
            Route::get('/merchants/{merchant}/changes/{change}/{type}', [ScreenController::class, 'changeDocument'])->whereNumber('change')->name('merchants.change-document');
            Route::get('/products', [ScreenController::class, 'products'])->name('products');
            Route::get('/products/{product}', [ScreenController::class, 'product'])->name('products.show');
            Route::get('/products/{product}/revision', [ScreenController::class, 'revision'])->name('products.revision');
            Route::get('/products/{product}/edit', [ScreenController::class, 'productEdit'])->name('products.edit');
            Route::get('/stock-requests', [ScreenController::class, 'stockRequests'])->name('stock-requests');
            // Buyers' ratings (docs/15-pre-launch.md, part 30).
            Route::get('/ratings', [ScreenController::class, 'ratings'])->name('ratings');
        });

        Route::middleware(AdminCan::class.':customers')->group(function () {
            Route::get('/customers', [ScreenController::class, 'customers'])->name('customers');
            Route::get('/customers/{customer}', [ScreenController::class, 'customer'])->name('customers.show');
            // Buyers waiting for a product that ran out (docs/15-pre-launch.md, part 48).
            Route::get('/stock-alerts', [ScreenController::class, 'stockAlerts'])->name('stock-alerts');
        });

        Route::middleware(AdminCan::class.':shop')->group(function () {
            Route::get('/shipping', [ScreenController::class, 'shipping'])->name('shipping');
            // Discount coupons (docs/15-pre-launch.md, part 21.6).
            Route::get('/coupons', [ScreenController::class, 'coupons'])->name('coupons');
            // The editable store texts (docs/15-pre-launch.md, part 13).
            Route::get('/content', [ScreenController::class, 'content'])->name('content');
            Route::get('/content/{key}', [ScreenController::class, 'contentEdit'])->name('content.edit');
            Route::get('/content/{key}/preview', ContentPreviewController::class)->name('content.preview');
        });

        Route::middleware(AdminCan::class.':primary')->group(function () {
            Route::get('/staff', [ScreenController::class, 'staff'])->name('staff');
            Route::get('/staff/create', [ScreenController::class, 'staffCreate'])->name('staff.create');
            Route::get('/staff/{staff}/edit', [ScreenController::class, 'staffEdit'])->whereNumber('staff')->name('staff.edit');
            Route::get('/settings', [ScreenController::class, 'settings'])->name('settings');
            Route::get('/logs', [ScreenController::class, 'logs'])->name('logs');
            // The trash (docs/15-pre-launch.md, part 33).
            Route::get('/trash', [ScreenController::class, 'trash'])->name('trash');
        });
    });
});

// An address with no route gets the 404 page inside the web group, so the session is there and the
// cart count and the account show right (docs/17-redesign.md, part 13, D-307).
Route::fallback(fn () => abort(404));
