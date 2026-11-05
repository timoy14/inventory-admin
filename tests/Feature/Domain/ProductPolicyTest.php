<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('product policy rules', function () {
    $owner = User::factory()->seller()->create();
    $product = Product::factory()->for($owner, 'seller')->create();

    $admin = User::factory()->admin()->create();
    $other = User::factory()->seller()->create();
    $customer = User::factory()->customer()->create();

    foreach (['update', 'delete'] as $ability) {
        expect($admin->can($ability, $product))->toBeTrue()
            ->and($owner->can($ability, $product))->toBeTrue()
            ->and($other->can($ability, $product))->toBeFalse()
            ->and($customer->can($ability, $product))->toBeFalse();
    }
});

test('a customer is denied even on an ownerless product', function () {
    $product = Product::factory()->create(['seller_id' => null]);
    $customer = User::factory()->customer()->create();

    expect($customer->can('update', $product))->toBeFalse();
});
