<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('seller orders show only own lines and no customer email', function () {
    $seller = User::factory()->seller()->create();
    $other = User::factory()->seller()->create();
    $customer = User::factory()->customer()->create(['name' => 'Cust', 'phone' => '555']);

    $order = Order::factory()->paid()->create(['customer_id' => $customer->id]);
    OrderItem::factory()->create(['order_id' => $order->id, 'seller_id' => $seller->id, 'unit_price' => '10.10', 'quantity' => 2, 'line_total' => '20.20']);
    OrderItem::factory()->create(['order_id' => $order->id, 'seller_id' => $seller->id, 'unit_price' => '0.10', 'quantity' => 1, 'line_total' => '0.10']);
    OrderItem::factory()->create(['order_id' => $order->id, 'seller_id' => $other->id, 'line_total' => '99.00']);

    $unrelated = Order::factory()->create();
    OrderItem::factory()->create(['order_id' => $unrelated->id, 'seller_id' => $other->id]);

    Sanctum::actingAs($seller);

    $this->getJson('/api/v1/seller/orders')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonCount(2, 'data.0.items')
        ->assertJsonPath('data.0.id', $order->id)
        ->assertJsonPath('data.0.customer', ['name' => 'Cust'])
        ->assertJsonPath('data.0.seller_total', '20.30')
        ->assertJsonPath('data.0.status', 'paid')
        ->assertJsonMissingPath('data.0.customer.email')
        ->assertJsonMissingPath('data.0.customer.phone')
        ->assertJsonStructure(['data' => [['id', 'number', 'status', 'created_at', 'customer', 'items' => [['product_name', 'unit_price', 'quantity', 'line_total']], 'seller_total']], 'links', 'meta']);
});
