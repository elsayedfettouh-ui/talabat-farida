<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [ListingController::class, 'all'])->name('products');
Route::get('/products/{sku}', ProductController::class)->name('product');
Route::get('/c/{slug}', [ListingController::class, 'category'])->name('category');
