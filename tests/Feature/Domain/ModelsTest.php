<?php

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('visible scope excludes inactive products and products of suspended sellers', function () {
    $active = User::factory()->seller()->create();
    $suspended = User::factory()->seller()->suspended()->create();

    Product::factory()->for($active, 'seller')->create();
    Product::factory()->for($active, 'seller')->create(['status' => ProductStatus::Inactive]);
    Product::factory()->for($suspended, 'seller')->create();
    Product::factory()->create(['seller_id' => null]);

    expect(Product::visible()->count())->toBe(2);
});

test('lowStock scope with threshold 5', function () {
    foreach ([0, 3, 5, 6] as $stock) {
        Product::factory()->create(['stock' => $stock]);
    }

    expect(Product::lowStock(5)->count())->toBe(2)
        ->and(Product::outOfStock()->count())->toBe(1);
});

test('revenue scope counts only paid and completed', function () {
    Order::factory()->pending()->create();
    Order::factory()->paid()->create();
    Order::factory()->completed()->create();
    Order::factory()->cancelled()->create();

    expect(Order::revenue()->count())->toBe(2)
        ->and(Order::revenue()->pluck('status')->all())->each->toBeIn([OrderStatus::Paid, OrderStatus::Completed]);
});

test('order number matches the expected format', function () {
    $order = Order::factory()->create();

    expect($order->number)->toMatch('/^ORD-\d{8}-[A-Z0-9]{5}$/');
});

test('product image urls are absolute public disk urls', function () {
    $product = Product::factory()->create(['images' => ['products/a.jpg']]);

    expect($product->imageUrls())->toBe([Storage::disk('public')->url('products/a.jpg')])
        ->and($product->imageUrls()[0])->toStartWith('http');
});

test('user relations resolve', function () {
    $seller = User::factory()->seller()->create();
    Product::factory()->for($seller, 'seller')->create();
    $customer = User::factory()->customer()->create();
    Order::factory()->for($customer, 'customer')->create();

    expect($seller->products)->toHaveCount(1)
        ->and($customer->orders)->toHaveCount(1)
        ->and($customer->cartItems)->toHaveCount(0);
});
