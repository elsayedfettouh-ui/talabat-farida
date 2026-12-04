<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutDoneController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TrackController;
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
