<?php

use App\Http\Controllers\Api\V1;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| NEMART REST API — v1 (PRD §9)
|--------------------------------------------------------------------------
| Consumed by the Flutter apps. Business rules live in services shared with
| the Inertia web app; clients never duplicate them.
*/

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {

    // Authentication
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::middleware('throttle:auth')->group(function () {
            Route::post('register', [V1\AuthController::class, 'register'])->name('register');
            Route::post('login', [V1\AuthController::class, 'login'])->name('login');
            Route::post('forgot-password', [V1\AuthController::class, 'forgotPassword'])->name('forgot-password');
        });

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('me', [V1\AuthController::class, 'me'])->name('me');
            Route::post('logout', [V1\AuthController::class, 'logout'])->name('logout');
        });
    });

    // Payment provider webhooks — authenticated by signature, not by user.
    Route::post('webhooks/{provider}', V1\PaymentWebhookController::class)
        ->withoutMiddleware('throttle:api')->middleware('throttle:300,1')->name('webhooks');

    // Public catalogue
    Route::get('categories', [V1\CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{category:slug}', [V1\CategoryController::class, 'show'])->name('categories.show');
    Route::get('brands', [V1\BrandController::class, 'index'])->name('brands.index');
    Route::get('banners', [V1\BannerController::class, 'index'])->name('banners.index');
    Route::get('products', [V1\ProductController::class, 'index'])->name('products.index');
    Route::get('products/compare', [V1\ProductController::class, 'compare'])->name('products.compare');
    Route::get('products/{slug}', [V1\ProductController::class, 'show'])->name('products.show');
    Route::get('search', [V1\ProductController::class, 'index'])->name('search');
    Route::get('products/{slug}/reviews', [V1\CustomerServiceController::class, 'productReviews'])->name('reviews.index');

    // Authenticated customer endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::patch('users/me', [V1\ProfileController::class, 'update'])->name('users.update');
        Route::delete('users/me', [V1\ProfileController::class, 'destroy'])->middleware('throttle:5,1')->name('users.destroy');

        Route::apiResource('addresses', V1\AddressController::class)->except('show');

        Route::get('cart', [V1\CartController::class, 'show'])->name('cart.show');
        Route::post('cart/items', [V1\CartController::class, 'store'])->name('cart.items.store');
        Route::patch('cart/items/{item}', [V1\CartController::class, 'update'])->name('cart.items.update');
        Route::delete('cart/items/{item}', [V1\CartController::class, 'destroy'])->name('cart.items.destroy');

        Route::get('wishlist', [V1\WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('wishlist/{product}', [V1\WishlistController::class, 'toggle'])->name('wishlist.toggle');

        Route::get('checkout/quote', [V1\CheckoutController::class, 'quote'])->name('checkout.quote');
        Route::post('checkout', [V1\CheckoutController::class, 'store'])->middleware(['throttle:10,1', 'idempotent'])->name('checkout.store');

        Route::get('orders', [V1\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [V1\OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/pay', [V1\OrderController::class, 'pay'])->middleware(['throttle:10,1', 'idempotent'])->name('orders.pay');
        Route::post('orders/{order}/cancel', [V1\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::get('payments/{reference}/verify', [V1\OrderController::class, 'verifyPayment'])->name('payments.verify');

        Route::get('quotations', [V1\CustomerServiceController::class, 'quotations'])->name('quotations.index');
        Route::get('quotations/{quotation}', [V1\CustomerServiceController::class, 'quotation'])->name('quotations.show');
        Route::post('quotations/{quotation}/accept', [V1\CustomerServiceController::class, 'acceptQuotation'])->middleware('idempotent')->name('quotations.accept');
        Route::post('quotations/{quotation}/decline', [V1\CustomerServiceController::class, 'declineQuotation'])->name('quotations.decline');

        Route::get('support-cases', [V1\CustomerServiceController::class, 'cases'])->name('support.index');
        Route::post('support-cases', [V1\CustomerServiceController::class, 'openCase'])->middleware('throttle:10,1')->name('support.store');
        Route::get('support-cases/{case}', [V1\CustomerServiceController::class, 'case'])->name('support.show');
        Route::post('support-cases/{case}/messages', [V1\CustomerServiceController::class, 'replyCase'])->middleware('throttle:30,1')->name('support.reply');

        Route::post('products/{slug}/reviews', [V1\CustomerServiceController::class, 'submitReview'])->middleware('throttle:10,1')->name('reviews.store');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::post('devices', [V1\CustomerServiceController::class, 'registerDevice'])->name('devices.store');
        Route::delete('devices', [V1\CustomerServiceController::class, 'unregisterDevice'])->name('devices.destroy');

        Route::get('rfqs', [V1\RfqController::class, 'index'])->name('rfqs.index');
        Route::post('rfqs', [V1\RfqController::class, 'store'])->name('rfqs.store');
    });
});
