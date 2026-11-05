<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

function sellerItem(User $seller, Order $order, string $lineTotal, int $qty): void
{
    OrderItem::factory()->for($order)->create([
        'seller_id' => $seller->id, 'quantity' => $qty, 'line_total' => $lineTotal, 'product_id' => Product::factory()->create(['seller_id' => $seller->id]),
    ]);
}

test('index lists only sellers with aggregates', function () {
    $seller = User::factory()->seller()->create();
    User::factory()->customer()->create();
    Product::factory()->count(2)->create(['seller_id' => $seller->id]);
    sellerItem($seller, Order::factory()->paid()->create(), '30.00', 2);
    sellerItem($seller, Order::factory()->pending()->create(), '99.00', 9);

    $this->get('/admin/sellers')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/sellers/Index')
        ->has('sellers.data', 1)
        ->where('sellers.data.0.id', $seller->id)
        ->where('sellers.data.0.products_count', 4)
        ->where('sellers.data.0.revenue', '30.00')
        ->has('sellers.data.0', fn (Assert $row) => $row
            ->hasAll(['id', 'name', 'email', 'phone', 'shop_name', 'status', 'created_at', 'products_count', 'revenue']))
        ->has('filters'));
});

test('search matches name, email or shop and status filters', function () {
    User::factory()->seller()->create(['name' => 'Alice', 'email' => 'a@example.com', 'shop_name' => 'Zed Shop']);
    User::factory()->seller()->create(['name' => 'Zed Bob', 'email' => 'b@example.com']);
    User::factory()->seller()->create(['name' => 'Carol', 'email' => 'c@example.com', 'status' => 'suspended']);

    $this->get('/admin/sellers?search=zed')->assertInertia(fn (Assert $page) => $page->has('sellers.data', 2));
    $this->get('/admin/sellers?status=suspended')->assertInertia(fn (Assert $page) => $page
        ->has('sellers.data', 1)->where('sellers.data.0.name', 'Carol'));
});

test('show revenue and units count only revenue orders and own items', function () {
    $seller = User::factory()->seller()->create();
    $other = User::factory()->seller()->create();
    $paid = Order::factory()->paid()->create();
    sellerItem($seller, $paid, '30.00', 2);
    sellerItem($seller, Order::factory()->completed()->create(), '10.50', 1);
    sellerItem($seller, Order::factory()->cancelled()->create(), '70.00', 7);
    sellerItem($other, $paid, '500.00', 5);
    Product::factory()->count(11)->create(['seller_id' => $seller->id]);

    $this->get("/admin/sellers/{$seller->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/sellers/Show')
        ->where('revenue', '40.50')
        ->where('units_sold', 3)
        ->has('products.data', 10)
        ->where('products.total', 14));
});

test('show with no sales gives zero totals', function () {
    $seller = User::factory()->seller()->create();

    $this->get("/admin/sellers/{$seller->id}")->assertInertia(fn (Assert $page) => $page
        ->where('revenue', '0.00')->where('units_sold', 0));
});

test('update saves shop_name for sellers', function () {
    $seller = User::factory()->seller()->create();

    $this->put("/admin/sellers/{$seller->id}", [
        'name' => 'N', 'email' => 'n@example.com', 'phone' => null, 'shop_name' => 'My Shop', 'role' => 'admin',
    ])->assertRedirect(route('admin.sellers.show', $seller))->assertSessionHas('success');

    $seller->refresh();
    expect($seller->shop_name)->toBe('My Shop')->and($seller->role->value)->toBe('seller');
});

test('suspend sets status and revokes tokens', function () {
    $seller = User::factory()->seller()->create();
    $seller->createToken('a');

    $this->patch("/admin/sellers/{$seller->id}/status", ['status' => 'suspended'])->assertRedirect()->assertSessionHas('success');

    expect($seller->fresh()->status->value)->toBe('suspended')->and($seller->tokens()->count())->toBe(0);
});

test('customer and admin ids on sellers routes 404', function () {
    $customer = User::factory()->customer()->create();
    $admin = User::factory()->admin()->create();

    foreach ([$customer, $admin] as $u) {
        $this->get("/admin/sellers/{$u->id}")->assertNotFound();
        $this->get("/admin/sellers/{$u->id}/edit")->assertNotFound();
        $this->put("/admin/sellers/{$u->id}", ['name' => 'x', 'email' => 'x@example.com'])->assertNotFound();
        $this->patch("/admin/sellers/{$u->id}/status", ['status' => 'suspended'])->assertNotFound();
    }
    expect($customer->fresh()->status->value)->toBe('active');
});
