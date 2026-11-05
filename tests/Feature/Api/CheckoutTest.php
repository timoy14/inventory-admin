<?php

use App\Enums\OrderStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

const API_TEST_MESSAGE = 'This is a testing site only. No real payment will be taken.';

function apiCheckoutCustomer(): User
{
    return tap(User::factory()->customer()->create(), fn ($u) => Sanctum::actingAs($u));
}

function apiCartWith(User $customer, array $productState = [], int $quantity = 2): Product
{
    $product = Product::factory()->create($productState + ['price' => '12.50', 'stock' => 5]);
    CartItem::factory()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => $quantity]);

    return $product;
}

test('checkout returns pending order with test_mode_message equal to default copy', function () {
    $customer = apiCheckoutCustomer();
    $product = apiCartWith($customer);

    $this->postJson('/api/v1/checkout')
        ->assertCreated()
        ->assertJsonPath('test_mode_message', API_TEST_MESSAGE)
        ->assertJsonPath('order.status', 'pending')
        ->assertJsonPath('order.payment_status', 'unpaid')
        ->assertJsonPath('order.subtotal', '25.00')
        ->assertJsonPath('order.total', '25.00')
        ->assertJsonPath('order.paid_at', null)
        ->assertJsonPath('order.items.0.product_id', $product->id)
        ->assertJsonPath('order.items.0.line_total', '25.00')
        ->assertJsonStructure(['order' => ['id', 'number', 'status', 'payment_status', 'subtotal', 'total', 'paid_at', 'created_at', 'items' => [['product_id', 'product_name', 'unit_price', 'quantity', 'line_total']]]]);

    expect($product->fresh()->stock)->toBe(5);
});

test('checkout with empty cart is 422', function () {
    apiCheckoutCustomer();

    $this->postJson('/api/v1/checkout')->assertUnprocessable()->assertJsonPath('error', 'cart_empty');
});

test('checkout rejects product of a suspended seller', function () {
    $customer = apiCheckoutCustomer();
    $product = apiCartWith($customer, ['seller_id' => User::factory()->seller()->suspended()]);

    $this->postJson('/api/v1/checkout')
        ->assertUnprocessable()
        ->assertJsonPath('error', 'insufficient_stock')
        ->assertJsonPath('product_ids', [$product->id]);
    expect(Order::count())->toBe(0);
});

test('pay returns paid order and TEST- reference', function () {
    $customer = apiCheckoutCustomer();
    $product = apiCartWith($customer);
    $orderId = $this->postJson('/api/v1/checkout')->json('order.id');

    $response = $this->postJson("/api/v1/orders/{$orderId}/pay")
        ->assertOk()
        ->assertJsonPath('order.status', 'paid')
        ->assertJsonPath('order.payment_status', 'paid')
        ->assertJsonPath('payment.method', 'test')
        ->assertJsonPath('test_mode_message', API_TEST_MESSAGE);

    expect($response->json('order.paid_at'))->not->toBeNull()
        ->and($response->json('payment.reference'))->toStartWith('TEST-')
        ->and($product->fresh()->stock)->toBe(3);
    $this->getJson('/api/v1/cart')->assertJsonCount(0, 'items');
});

test('pay twice gives 422 order_not_payable and no second payment or stock change', function () {
    $customer = apiCheckoutCustomer();
    $product = apiCartWith($customer);
    $orderId = $this->postJson('/api/v1/checkout')->json('order.id');
    $this->postJson("/api/v1/orders/{$orderId}/pay")->assertOk();

    $this->postJson("/api/v1/orders/{$orderId}/pay")
        ->assertUnprocessable()
        ->assertJsonPath('error', 'order_not_payable');

    expect(Payment::count())->toBe(1)->and($product->fresh()->stock)->toBe(3);
});

test('pay when stock ran out gives 422 insufficient_stock with product_ids', function () {
    $customer = apiCheckoutCustomer();
    $product = apiCartWith($customer);
    $orderId = $this->postJson('/api/v1/checkout')->json('order.id');
    $product->update(['stock' => 1]);

    $this->postJson("/api/v1/orders/{$orderId}/pay")
        ->assertUnprocessable()
        ->assertJsonPath('error', 'insufficient_stock')
        ->assertJsonPath('product_ids', [$product->id]);

    expect(Payment::count())->toBe(0)->and(Order::find($orderId)->status->value)->toBe('pending');
});

test('cannot view, pay or cancel another customers order', function () {
    $order = Order::factory()->create();
    apiCheckoutCustomer();

    $this->getJson("/api/v1/orders/{$order->id}")->assertForbidden();
    $this->postJson("/api/v1/orders/{$order->id}/pay")->assertForbidden();
    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertForbidden();

    expect($order->fresh()->status->value)->toBe('pending')->and(Payment::count())->toBe(0);
});

test('orders list is own only, newest first, paginated', function () {
    $customer = apiCheckoutCustomer();
    $first = Order::factory()->create(['customer_id' => $customer->id]);
    $second = Order::factory()->create(['customer_id' => $customer->id]);
    Order::factory()->create();

    $this->getJson('/api/v1/orders')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $second->id)
        ->assertJsonPath('data.1.id', $first->id)
        ->assertJsonStructure(['data', 'links', 'meta']);
});

test('customer cancels own pending order', function () {
    $customer = apiCheckoutCustomer();
    $order = Order::factory()->create(['customer_id' => $customer->id]);

    $this->postJson("/api/v1/orders/{$order->id}/cancel")
        ->assertOk()
        ->assertJsonPath('status', 'cancelled');
});

test('customer cannot cancel a paid order', function () {
    $customer = apiCheckoutCustomer();
    $order = Order::factory()->paid()->create(['customer_id' => $customer->id]);

    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertForbidden();
    expect($order->fresh()->status->value)->toBe('paid');
});

test('seller cannot use checkout or orders', function () {
    Sanctum::actingAs(User::factory()->seller()->create());

    $this->postJson('/api/v1/checkout')->assertForbidden();
    $this->getJson('/api/v1/orders')->assertForbidden();
});

test('deleted product still shows snapshot in order detail', function () {
    $customer = apiCheckoutCustomer();
    $product = apiCartWith($customer, ['name' => 'Old Mug', 'price' => '7.25'], 1);
    $orderId = $this->postJson('/api/v1/checkout')->json('order.id');
    $product->delete();

    $this->getJson("/api/v1/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('items.0.product_name', 'Old Mug')
        ->assertJsonPath('items.0.unit_price', '7.25');
});

test('cancel API refuses a paid order even if the policy check was raced', function () {
    $customer = apiCheckoutCustomer();
    $order = Order::factory()->paid()->create(['customer_id' => $customer->id]);
    Gate::before(fn () => true); // simulate the stale pre-lock policy pass

    $this->postJson("/api/v1/orders/{$order->id}/cancel")
        ->assertUnprocessable()->assertJsonPath('error', 'invalid_status_transition');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});
