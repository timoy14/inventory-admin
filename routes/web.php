<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SellerController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin')->name('home');

Route::middleware(['auth', 'verified'])->get('dashboard', fn () => redirect()->route('admin.dashboard'))
    ->name('dashboard');

Route::middleware('admin.panel')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::patch('products/{product}/stock', [ProductController::class, 'stock'])->name('products.stock');
        Route::resource('products', ProductController::class)->except('show');
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::patch('customers/{customer}/status', [CustomerController::class, 'status'])->name('customers.status');
        Route::resource('customers', CustomerController::class)->only(['index', 'show', 'edit', 'update']);
        Route::patch('orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::resource('orders', OrderController::class)->only(['index', 'show']);

        Route::patch('sellers/{seller}/status', [SellerController::class, 'status'])->name('sellers.status');
        Route::resource('sellers', SellerController::class)->only(['index', 'show', 'edit', 'update']);

        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });

require __DIR__.'/settings.php';
