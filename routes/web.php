<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductReviewController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController as AdminForgotPasswordController;
use App\Http\Controllers\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Auth\ResetPasswordController as AdminResetPasswordController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\AddressController;
use App\Http\Controllers\Storefront\Auth\ForgotPasswordController as StorefrontForgotPasswordController;
use App\Http\Controllers\Storefront\Auth\LoginController as StorefrontLoginController;
use App\Http\Controllers\Storefront\Auth\RegisterController;
use App\Http\Controllers\Storefront\Auth\ResetPasswordController as StorefrontResetPasswordController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\NotificationController as StorefrontNotificationController;
use App\Http\Controllers\Storefront\OrderController as StorefrontOrderController;
use App\Http\Controllers\Storefront\ReviewController;
use App\Http\Controllers\Storefront\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', array_keys(config('app.available_locales', ['en' => []])))
    ->name('locale.switch');

Route::get('/', HomeController::class)->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{product:slug}', [ShopController::class, 'show'])->name('shop.show');

// Session cart (public — guests allowed). JSON responses used by mini-cart AJAX.
// These writes have no login, so throttle them to limit cart noise.
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->middleware('throttle:30,1')->name('cart.store');
Route::patch('/cart/{variant}', [CartController::class, 'update'])->middleware('throttle:30,1')->name('cart.update');
Route::delete('/cart/{variant}', [CartController::class, 'destroy'])->middleware('throttle:30,1')->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
// Public checkout writes can reserve stock or guess coupon codes, so they need
// abuse limits even though the shopper is not logged in.
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:5,1')->name('checkout.coupon.store');
Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->middleware('throttle:10,1')->name('checkout.coupon.destroy');
Route::get('/checkout/success/{order:order_number}', [CheckoutController::class, 'success'])->name('checkout.success');

Route::middleware('guest')->group(function () {
    Route::get('/login', [StorefrontLoginController::class, 'create'])->name('login');
    Route::post('/login', [StorefrontLoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
    Route::get('/forgot-password', [StorefrontForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [StorefrontForgotPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [StorefrontResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [StorefrontResetPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::post('/logout', [StorefrontLoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/account', [AccountController::class, 'update'])->name('account.update');

    Route::prefix('account')->name('account.')->group(function () {
        Route::resource('addresses', AddressController::class)->except(['show']);
        Route::patch('/addresses/{address}/default', [AddressController::class, 'makeDefault'])->name('addresses.default');
        Route::get('/orders', [StorefrontOrderController::class, 'index'])->name('orders.index');
        // {order:order_number} binds the Order by order_number, not by id.
        Route::get('/orders/{order:order_number}', [StorefrontOrderController::class, 'show'])->name('orders.show');
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::get('/notifications', [StorefrontNotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/read-all', [StorefrontNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/open', [StorefrontNotificationController::class, 'open'])->name('notifications.open');
        Route::patch('/notifications/{notification}/read', [StorefrontNotificationController::class, 'read'])->name('notifications.read');
    });
});

Route::post('/shop/{product:slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('shop.reviews.store');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'create'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('login.store');
        Route::get('/forgot-password', [AdminForgotPasswordController::class, 'create'])->name('password.request');
        Route::post('/forgot-password', [AdminForgotPasswordController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('password.email');
        Route::get('/reset-password/{token}', [AdminResetPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reset-password', [AdminResetPasswordController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('password.update');
    });

    Route::post('/logout', [AdminLoginController::class, 'destroy'])
        ->middleware('auth')
        ->name('logout');

    Route::middleware(['auth', 'staff'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::patch('/notifications/read-all', [AdminNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/open', [AdminNotificationController::class, 'open'])->name('notifications.open');
        Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'read'])->name('notifications.read');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order:order_number}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order:order_number}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('roles', RoleController::class)->except(['show']);
        Route::resource('brands', BrandController::class)->except(['show']);
        Route::resource('coupons', CouponController::class)->except(['show']);
        Route::get('/reviews', [ProductReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{review}', [ProductReviewController::class, 'show'])->name('reviews.show');
        Route::patch('/reviews/{review}/approve', [ProductReviewController::class, 'approve'])->name('reviews.approve');
        Route::patch('/reviews/{review}/hide', [ProductReviewController::class, 'hide'])->name('reviews.hide');
        Route::delete('/reviews/{review}', [ProductReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::resource('products', ProductController::class);
        Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/products/{product}/variants/{variant}/stock/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
        Route::put('/products/{product}/variants/{variant}/stock', [InventoryController::class, 'update'])->name('inventory.update');
        Route::get('/stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');
        Route::get('/stock-movements/create', [StockMovementController::class, 'create'])->name('stock-movements.create');
        Route::post('/stock-movements', [StockMovementController::class, 'store'])->name('stock-movements.store');
        Route::resource('products.variants', ProductVariantController::class)->except(['show']);
        Route::resource('products.images', ProductImageController::class)
            ->except(['create', 'show', 'edit']);
    });
});
