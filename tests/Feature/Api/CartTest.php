<?php

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function apiCartCustomer(): User
{
    return tap(User::factory()->customer()->create(), fn ($u) => Sanctum::actingAs($u));
}

test('customer can add, update and remove cart items', function () {
    $customer = apiCartCustomer();
    $product = Product::factory()->create(['price' => '10.10', 'stock' => 10]);

    $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 2])
        ->assertOk()
        ->assertJsonPath('items.0.product_id', $product->id)
        ->assertJsonPath('items.0.quantity', 2)
        ->assertJsonPath('items.0.unit_price', '10.10')
        ->assertJsonPath('items.0.line_total', '20.20')
        ->assertJsonPath('items.0.product.id', $product->id)
        ->assertJsonPath('subtotal', '20.20');

    $this->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 3])
        ->assertOk()
        ->assertJsonPath('items.0.quantity', 3)
        ->assertJsonPath('subtotal', '30.30');

    $this->getJson('/api/v1/cart')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('subtotal', '30.30');

    $this->deleteJson("/api/v1/cart/items/{$product->id}")
        ->assertOk()
        ->assertJsonCount(0, 'items')
        ->assertJsonPath('subtotal', '0.00');

    expect(CartItem::where('user_id', $customer->id)->count())->toBe(0);
});

test('invalid quantities are rejected and create no row', function (mixed $quantity) {
    $customer = apiCartCustomer();
    $product = Product::factory()->create();

    $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => $quantity])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');

    expect(CartItem::where('user_id', $customer->id)->count())->toBe(0);
})->with([0, -1, 'abc', 1.5, null]);

test('patch with quantity 0 is a validation error and keeps the row', function () {
    $customer = apiCartCustomer();
    $product = Product::factory()->create();
    CartItem::factory()->create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);

    $this->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');

    expect(CartItem::where('user_id', $customer->id)->value('quantity'))->toBe(2);
});

test('unknown product id is a validation error', function () {
    apiCartCustomer();

    $this->postJson('/api/v1/cart/items', ['product_id' => 99999, 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('product_id');
});

test('over stock gives 422 insufficient_stock', function () {
    apiCartCustomer();
    $product = Product::factory()->create(['stock' => 2]);

    $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 3])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'insufficient_stock')
        ->assertJsonPath('product_ids', [$product->id]);
});

test('invisible product cannot be added', function () {
    apiCartCustomer();
    $product = Product::factory()->inactive()->create();

    $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonPath('error', 'insufficient_stock');
});

test('customer can remove a line whose product was soft-deleted', function () {
    $customer = apiCartCustomer();
    $product = Product::factory()->create();
    CartItem::factory()->create(['user_id' => $customer->id, 'product_id' => $product->id]);
    $product->delete();

    // Viewing the cart must not crash on the deleted product.
    $this->getJson('/api/v1/cart')->assertOk()->assertJsonCount(1, 'items');

    $this->deleteJson("/api/v1/cart/items/{$product->id}")->assertOk()->assertJsonCount(0, 'items');
    expect(CartItem::where('user_id', $customer->id)->count())->toBe(0);
});

test('customer can remove a line whose product became inactive', function () {
    $customer = apiCartCustomer();
    $product = Product::factory()->inactive()->create();
    CartItem::factory()->create(['user_id' => $customer->id, 'product_id' => $product->id]);

    $this->deleteJson("/api/v1/cart/items/{$product->id}")->assertOk()->assertJsonCount(0, 'items');
});

test('patching a soft-deleted product is 404', function () {
    apiCartCustomer();
    $product = Product::factory()->create();
    $product->delete();

    $this->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 1])->assertNotFound();
});

test('cart is per customer', function () {
    $other = User::factory()->customer()->create();
    CartItem::factory()->create(['user_id' => $other->id]);
    apiCartCustomer();

    $this->getJson('/api/v1/cart')->assertOk()->assertJsonCount(0, 'items');
});

test('seller cannot use the cart and guests are rejected', function () {
    $this->getJson('/api/v1/cart')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->seller()->create());

    $this->getJson('/api/v1/cart')->assertForbidden();
    $this->postJson('/api/v1/cart/items', ['product_id' => 1, 'quantity' => 1])->assertForbidden();
});
