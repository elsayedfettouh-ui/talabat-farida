<?php

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutDoneController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ListingController::class, 'all'])->name('products');
Route::get('/products/{sku}', ProductController::class)->name('product');
Route::get('/search', SearchController::class)->name('search');
Route::view('/cart', 'pages.cart')->name('cart');
Route::get('/checkout', CheckoutController::class)->name('checkout');
Route::get('/checkout/done', CheckoutDoneController::class)->name('checkout.done');
Route::get('/c/{slug}', [ListingController::class, 'category'])->name('category');
