<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderTrackingController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer-Facing Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

// Locale Switching
Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'ar'])) {
        session(['locale' => $locale]);
    }
    return redirect()->back();
})->name('locale.switch');

// Products
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

// Search
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])->middleware('throttle:60,1')->name('search.suggestions');

// Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::middleware('throttle:100,1')->group(function () {
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/{variantId}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{variantId}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
});

// Checkout
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/failure', [CheckoutController::class, 'failure'])->name('checkout.failure');
Route::match(['GET', 'POST'], '/checkout/paymob/callback', [CheckoutController::class, 'paymobCallback'])
    ->middleware('throttle:60,1')
    ->name('checkout.paymob.callback');

// Order Tracking
Route::get('/track-order', [OrderTrackingController::class, 'show'])->name('orders.track');
Route::post('/track-order', [OrderTrackingController::class, 'track'])->middleware('throttle:20,1')->name('orders.track.submit');

/*
|--------------------------------------------------------------------------
| Admin Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Admin Dashboard Routes (Protected)
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->middleware(\App\Http\Middleware\AdminAuthentication::class)->group(function () {
    // Dashboard
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/active-visitors', [Admin\DashboardController::class, 'activeVisitors'])->name('dashboard.visitors');

    // Products
    Route::resource('products', Admin\ProductController::class)->except(['show']);
    Route::post('products/{product}/images', [Admin\ProductController::class, 'addImages'])->name('products.images.add');
    Route::delete('products/images/{image}', [Admin\ProductController::class, 'removeImage'])->name('products.images.remove');
    Route::post('products/{product}/images/reorder', [Admin\ProductController::class, 'reorderImages'])->name('products.images.reorder');
    Route::post('products/{product}/variants', [Admin\ProductController::class, 'addVariant'])->name('products.variants.add');
    Route::patch('products/variants/{variant}', [Admin\ProductController::class, 'updateVariant'])->name('products.variants.update');
    Route::delete('products/variants/{variant}', [Admin\ProductController::class, 'deleteVariant'])->name('products.variants.delete');

    // Orders
    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');

    // Categories
    Route::get('categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    // Customers
    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');

    // Coupons
    Route::get('coupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
    Route::post('coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::patch('coupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
    Route::patch('coupons/{coupon}/toggle', [Admin\CouponController::class, 'toggleStatus'])->name('coupons.toggle');
    Route::delete('coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

    // Settings
    Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
});
