<?php

use App\Exceptions\Domain\InsufficientStockException;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('add increments existing line', function () {
    $user = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 10]);
    $cart = app(Cart::class);

    $cart->add($user, $product, 2);
    $item = $cart->add($user, $product, 3);

    expect($item->quantity)->toBe(5)
        ->and(CartItem::where('user_id', $user->id)->count())->toBe(1);
});

test('add more than stock throws InsufficientStockException', function () {
    $user = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 3]);
    $cart = app(Cart::class);

    $cart->add($user, $product, 2);

    expect(fn () => $cart->add($user, $product, 2))->toThrow(InsufficientStockException::class);
    expect(CartItem::first()->quantity)->toBe(2);
});

test('quantity 0 and -1 throw InvalidArgumentException', function (int $qty) {
    $user = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 10]);
    $cart = app(Cart::class);

    expect(fn () => $cart->add($user, $product, $qty))->toThrow(InvalidArgumentException::class);
    $cart->add($user, $product, 1);
    expect(fn () => $cart->update($user, $product, $qty))->toThrow(InvalidArgumentException::class);
    expect(CartItem::first()->quantity)->toBe(1);
})->with([0, -1]);

test('cannot add product of suspended seller', function () {
    $user = User::factory()->customer()->create();
    $seller = User::factory()->seller()->suspended()->create();
    $product = Product::factory()->for($seller, 'seller')->create();

    $thrown = null;
    try {
        app(Cart::class)->add($user, $product, 1);
    } catch (InsufficientStockException $e) {
        $thrown = $e;
    }

    expect($thrown)->not->toBeNull()
        ->and($thrown->context())->toBe(['product_ids' => [$product->id]])
        ->and(CartItem::count())->toBe(0);
});

test('update sets quantity and checks stock', function () {
    $user = User::factory()->customer()->create();
    $product = Product::factory()->create(['stock' => 4]);
    $cart = app(Cart::class);

    $cart->add($user, $product, 1);
    expect($cart->update($user, $product, 4)->quantity)->toBe(4);
    expect(fn () => $cart->update($user, $product, 5))->toThrow(InsufficientStockException::class);
});

test('remove and clear', function () {
    $user = User::factory()->customer()->create();
    $a = Product::factory()->create();
    $b = Product::factory()->create();
    $cart = app(Cart::class);

    $cart->add($user, $a, 1);
    $cart->add($user, $b, 1);
    $cart->remove($user, $a);
    expect($cart->items($user))->toHaveCount(1);
    $cart->clear($user);
    expect($cart->items($user))->toHaveCount(0);
});

test('subtotal sums price × qty', function () {
    $user = User::factory()->customer()->create();
    $a = Product::factory()->create(['price' => '10.10', 'stock' => 10]);
    $b = Product::factory()->create(['price' => '0.20', 'stock' => 10]);
    $cart = app(Cart::class);

    expect($cart->subtotal($user))->toBe('0.00');
    $cart->add($user, $a, 3);
    $cart->add($user, $b, 3);

    expect($cart->subtotal($user))->toBe('30.90');
});
