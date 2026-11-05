<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PublicSettingController;
use App\Http\Controllers\Api\V1\SellerOrderController;
use App\Http\Controllers\Api\V1\SellerProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Guest routes: throttled per IP, with a stricter limit on credential endpoints.
    Route::middleware(['throttle:api', 'throttle:auth'])->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::get('settings/public', PublicSettingController::class)->middleware('throttle:api');

    // Authenticated routes: throttle:api runs after auth so it is keyed by user id.
    Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::get('products', [CatalogController::class, 'index']);
        Route::get('products/{id}', [CatalogController::class, 'show'])->whereNumber('id');
        Route::get('categories', [CatalogController::class, 'categories']);

        Route::middleware('role:customer')->group(function () {
            Route::get('cart', [CartController::class, 'show']);
            Route::post('cart/items', [CartController::class, 'store']);
            Route::patch('cart/items/{product}', [CartController::class, 'update']);
            Route::delete('cart/items/{product}', [CartController::class, 'destroy'])->withTrashed();

            Route::post('checkout', CheckoutController::class);
            Route::get('orders', [OrderController::class, 'index']);
            Route::get('orders/{order}', [OrderController::class, 'show']);
            Route::post('orders/{order}/pay', [OrderController::class, 'pay']);
            Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
        });

        Route::middleware('role:seller')->prefix('seller')->group(function () {
            Route::apiResource('products', SellerProductController::class)->names('seller.products');
            Route::get('orders', [SellerOrderController::class, 'index']);
        });
    });
});
