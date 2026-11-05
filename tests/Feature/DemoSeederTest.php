<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DashboardMetrics;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('demo seeder populates dashboard', function () {
    $this->seed(DemoSeeder::class);

    expect(User::sellers()->count())->toBe(5)
        ->and(User::customers()->count())->toBe(20)
        ->and(Category::count())->toBe(6)
        ->and(Product::count())->toBe(50)
        ->and(Product::whereNull('seller_id')->count())->toBe(5)
        ->and(Product::outOfStock()->count())->toBeGreaterThan(0)
        ->and(Order::revenue()->count())->toBeGreaterThan(50)
        ->and(Order::where('status', OrderStatus::Pending)->count())->toBeGreaterThan(0)
        ->and(Order::where('status', OrderStatus::Cancelled)->count())->toBeGreaterThan(0)
        ->and(app(DashboardMetrics::class)->summary()['revenue_total'])->toBeNumeric()
        ->and((float) app(DashboardMetrics::class)->summary()['revenue_total'])->toBeGreaterThan(0);
});

test('demo orders stay within the last 60 days', function () {
    $this->seed(DemoSeeder::class);

    $now = now();
    $oldest = Order::min('created_at');

    expect(Carbon::parse($oldest)->greaterThanOrEqualTo($now->copy()->subDays(60)->startOfDay()))->toBeTrue()
        ->and(Order::where('created_at', '>', $now)->count())->toBe(0)
        ->and(Order::where('created_at', '>=', $now->copy()->subDays(30))->count())->toBeGreaterThan(10)
        ->and((float) app(DashboardMetrics::class)->summary()['revenue_month'])->toBeGreaterThan(0);
});
