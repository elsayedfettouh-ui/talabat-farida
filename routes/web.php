<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutDoneController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\Merchant\MerchantController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TrackController;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureMerchantReady;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ListingController::class, 'all'])->name('products');
Route::get('/products/{sku}', ProductController::class)->name('product');
Route::get('/search', SearchController::class)->name('search');
Route::view('/cart', 'pages.cart')->name('cart');
Route::get('/checkout', CheckoutController::class)->name('checkout');
Route::get('/checkout/done', CheckoutDoneController::class)->name('checkout.done');
Route::get('/login', [AccountController::class, 'login'])->name('login');
Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
Route::get('/account', [AccountController::class, 'index'])->name('account');
Route::get('/account/orders/{no}', [AccountController::class, 'order'])->where('no', '[0-9]{1,12}')->name('account.order');
Route::get('/track/{no?}', TrackController::class)->where('no', '[0-9]{1,12}')->name('track');
foreach (InfoController::PAGES as $page) {
    Route::get('/'.$page, InfoController::class)->defaults('page', $page)->name('info.'.$page);
}
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/c/{slug}', [ListingController::class, 'category'])->name('category');

// Merchant sign-in, sign-up and status (docs/12-accounts.md, part 2).
Route::prefix('merchant')->name('merchant.')->group(function () {
    Route::middleware('guest:merchant')->group(function () {
        Route::view('/login', 'panel.merchant.page', ['title' => 'panel.merchant.login_title', 'component' => 'merchant.login'])->name('login');
        Route::view('/register', 'panel.merchant.page', ['title' => 'panel.merchant.register_title', 'component' => 'merchant.register'])->name('register');
    });

    Route::middleware(['auth:merchant', EnsureMerchantReady::class])->group(function () {
        Route::get('/', [MerchantController::class, 'home'])->name('home');
        Route::get('/status', [MerchantController::class, 'status'])->name('status');
        Route::get('/status/edit', [MerchantController::class, 'edit'])->name('status.edit');
        Route::view('/password', 'panel.merchant.page', ['title' => 'panel.merchant.password_title', 'component' => 'merchant.password'])->name('password');
    });
    Route::post('/logout', [MerchantController::class, 'logout'])->middleware('auth:merchant')->name('logout');
});

// Super admin sign-in with a second step (docs/12-accounts.md, part 6).
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::view('/login', 'panel.admin.page', ['title' => 'panel.admin.login_title', 'component' => 'admin.login'])->name('login');
        Route::get('/two-factor/setup', [AdminController::class, 'setup'])->name('two-factor.setup');
        Route::get('/two-factor', [AdminController::class, 'challenge'])->name('two-factor');
    });

    Route::middleware(['auth:admin', AdminIdleTimeout::class])->group(function () {
        Route::get('/', [AdminController::class, 'home'])->name('home');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
    });
});
