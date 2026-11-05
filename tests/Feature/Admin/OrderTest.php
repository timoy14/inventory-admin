<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('index filters by status and date range', function () {
    $old = Order::factory()->paid()->create(['created_at' => '2026-01-10 23:30:00']);
    $inRange = Order::factory()->paid()->create(['created_at' => '2026-02-15 12:00:00']);
    $edge = Order::factory()->paid()->create(['created_at' => '2026-02-28 23:59:00']);
    Order::factory()->pending()->create(['created_at' => '2026-02-15 12:00:00']);

    $this->get('/admin/orders?status=paid&from=2026-02-01&to=2026-02-28')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/orders/Index')
            ->has('orders.data', 2)
            ->where('orders.data.0.id', $edge->id)
            ->where('orders.data.1.id', $inRange->id)
            ->where('filters', ['search' => null, 'status' => 'paid', 'from' => '2026-02-01', 'to' => '2026-02-28']));

    $this->get('/admin/orders?from=not-a-date&status=bogus')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('orders.data', 4)->where('filters.from', null)->where('filters.status', null));
});

test('index rows have the documented shape and paginate 15', function () {
    $customer = User::factory()->customer()->create(['name' => 'Jane Buyer']);
    $order = Order::factory()->for($customer, 'customer')->create();
    OrderItem::factory()->for($order)->count(2)->create();
    Order::factory()->count(16)->create();

    $this->get('/admin/orders')->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 15)->where('orders.total', 17));

    $this->get('/admin/orders?search='.$order->number)->assertInertia(fn (Assert $page) => $page
        ->has('orders.data.0', fn (Assert $row) => $row
            ->where('customer_name', 'Jane Buyer')
            ->where('items_count', 2)
            ->hasAll(['id', 'number', 'total', 'status', 'payment_status', 'created_at'])));
});

test('search by order number', function () {
    $target = Order::factory()->create(['number' => 'ORD-20260101-AAAAA']);
    Order::factory()->create(['number' => 'ORD-20260101-BBBBB']);

    $this->get('/admin/orders?search=AAAAA')->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)->where('orders.data.0.id', $target->id));
});

test('search matches customer name or email and escapes wildcards', function () {
    $a = User::factory()->customer()->create(['name' => 'Alice Zed', 'email' => 'a@example.com']);
    $b = User::factory()->customer()->create(['name' => 'Bob', 'email' => 'zed@example.com']);
    $c = User::factory()->customer()->create(['name' => 'Carol', 'email' => 'c@example.com']);
    $pct = User::factory()->customer()->create(['name' => '100% Dan', 'email' => 'dan@example.com']);
    $under = User::factory()->customer()->create(['name' => 'Eve_Smith', 'email' => 'eve@example.com']);
    $pctOrder = Order::factory()->for($pct, 'customer')->create();
    $underOrder = Order::factory()->for($under, 'customer')->create();
    Order::factory()->for($a, 'customer')->create();
    Order::factory()->for($b, 'customer')->create();
    Order::factory()->for($c, 'customer')->create();

    $this->get('/admin/orders?search=zed')->assertInertia(fn (Assert $page) => $page->has('orders.data', 2));
    $this->get('/admin/orders?search=%25')->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)->where('orders.data.0.id', $pctOrder->id));
    $this->get('/admin/orders?search=_')->assertInertia(fn (Assert $page) => $page
        ->has('orders.data', 1)->where('orders.data.0.id', $underOrder->id));
});

test('show includes allowed transitions', function () {
    $paid = Order::factory()->paid()->create();
    $pending = Order::factory()->pending()->create();
    $done = Order::factory()->completed()->create();

    $this->get("/admin/orders/{$paid->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/orders/Show')
        ->where('allowed_transitions', ['completed', 'cancelled']));
    $this->get("/admin/orders/{$pending->id}")->assertInertia(fn (Assert $page) => $page
        ->where('allowed_transitions', ['cancelled']));
    $this->get("/admin/orders/{$done->id}")->assertInertia(fn (Assert $page) => $page
        ->where('allowed_transitions', []));
});

test('show exposes customer, items and payment', function () {
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->for($order)->create(['product_name' => 'Widget', 'unit_price' => '2.50', 'quantity' => 2, 'line_total' => '5.00']);
    Payment::factory()->for($order)->create(['method' => 'test', 'amount' => '5.00']);

    $this->get("/admin/orders/{$order->id}")->assertInertia(fn (Assert $page) => $page
        ->where('customer.id', $order->customer_id)
        ->where('payment.method', 'test')
        ->where('payment.amount', '5.00')
        ->has('payment', fn (Assert $p) => $p->hasAll(['method', 'reference', 'status', 'amount', 'created_at']))
        ->has('order.items', 1)
        ->where('order.items.0.product_name', 'Widget')
        ->where('order.items.0.unit_price', '2.50'));
});

test('show works for an order without payment', function () {
    $order = Order::factory()->pending()->create();

    $this->get("/admin/orders/{$order->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('payment', null));
});

test('status update to cancelled restores stock', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $product->id, 'quantity' => 2]);
    Payment::factory()->for($order)->create();

    $this->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($order->fresh()->status->value)->toBe('cancelled')
        ->and($product->fresh()->stock)->toBe(5);
});

test('invalid transition redirects back with error flash', function () {
    $order = Order::factory()->completed()->create();

    $this->from("/admin/orders/{$order->id}")
        ->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
        ->assertRedirect("/admin/orders/{$order->id}")
        ->assertSessionHas('error');

    expect($order->fresh()->status->value)->toBe('completed');
});

test('status update rejects unknown status values', function () {
    $order = Order::factory()->paid()->create();

    $this->patch("/admin/orders/{$order->id}/status", ['status' => 'bogus'])
        ->assertSessionHasErrors('status');
});

test('soft-deleted product still shows snapshot name and price on order show', function () {
    $product = Product::factory()->create(['name' => 'Live Name', 'price' => '99.00']);
    $order = Order::factory()->paid()->create();
    OrderItem::factory()->for($order)->create([
        'product_id' => $product->id,
        'product_name' => 'Snapshot Name',
        'unit_price' => '12.50',
        'quantity' => 2,
        'line_total' => '25.00',
    ]);
    $product->delete();

    $this->get("/admin/orders/{$order->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('order.items.0.product_name', 'Snapshot Name')
        ->where('order.items.0.unit_price', '12.50')
        ->where('order.items.0.line_total', '25.00')
        ->where('order.items.0.product_url', null));
});

test('existing product links to edit page', function () {
    $product = Product::factory()->create();
    $order = Order::factory()->create();
    OrderItem::factory()->for($order)->create(['product_id' => $product->id]);

    $this->get("/admin/orders/{$order->id}")->assertInertia(fn (Assert $page) => $page
        ->where('order.items.0.product_url', "/admin/products/{$product->id}/edit"));
});
