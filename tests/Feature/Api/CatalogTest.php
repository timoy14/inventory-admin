<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('catalog hides inactive and suspended-seller products', function () {
    $shown = Product::factory()->create();
    $inactive = Product::factory()->inactive()->create();
    $suspended = Product::factory()->create(['seller_id' => User::factory()->seller()->suspended()]);

    Sanctum::actingAs(User::factory()->customer()->create());

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $shown->id)
        ->assertJsonStructure(['data', 'links', 'meta']);

    $this->getJson('/api/v1/products/'.$shown->id)->assertOk()->assertJsonPath('id', $shown->id);
    $this->getJson('/api/v1/products/'.$inactive->id)->assertNotFound();
    $this->getJson('/api/v1/products/'.$suspended->id)->assertNotFound();
});

test('catalog search matches name or sku and escapes wildcards', function () {
    Product::factory()->create(['name' => 'Blue Mug', 'sku' => 'AAA-1']);
    Product::factory()->create(['name' => 'Red Hat', 'sku' => 'MUGSET-9']);
    Product::factory()->create(['name' => 'Plain Shirt', 'sku' => 'ZZZ-1']);
    Product::factory()->create(['name' => '100% Cotton', 'sku' => 'COT-1']);

    Sanctum::actingAs(User::factory()->customer()->create());

    $this->getJson('/api/v1/products?search=mug')->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/products?search=%25')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/products?search=_')->assertJsonCount(0, 'data');
});

test('catalog filters by category and paginates 20', function () {
    $cat = Category::factory()->create();
    Product::factory()->count(21)->create(['category_id' => $cat->id]);
    Product::factory()->count(2)->create();

    Sanctum::actingAs(User::factory()->customer()->create());

    $this->getJson('/api/v1/products?category_id='.$cat->id)
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.total', 21);
});

test('customer can browse and sellers can too', function () {
    Product::factory()->create();

    Sanctum::actingAs(User::factory()->customer()->create());
    $this->getJson('/api/v1/products')->assertOk();

    Sanctum::actingAs(User::factory()->seller()->create());
    $this->getJson('/api/v1/products')->assertOk();
});

test('catalog requires authentication', function () {
    $this->getJson('/api/v1/products')->assertUnauthorized();
});

test('product resource shape and image urls are absolute', function () {
    $seller = User::factory()->seller()->create(['shop_name' => 'Shop']);
    $cat = Category::factory()->create();
    $p = Product::factory()->create([
        'seller_id' => $seller->id, 'category_id' => $cat->id,
        'price' => 5, 'images' => ['products/a.jpg'],
    ]);

    Sanctum::actingAs(User::factory()->customer()->create());

    $res = $this->getJson('/api/v1/products/'.$p->id)->assertOk()
        ->assertJsonPath('price', '5.00')
        ->assertJsonPath('status', 'active')
        ->assertJsonPath('category', ['id' => $cat->id, 'name' => $cat->name])
        ->assertJsonPath('seller', ['id' => $seller->id, 'name' => $seller->name, 'shop_name' => 'Shop'])
        ->assertJsonStructure(['id', 'name', 'slug', 'description', 'sku', 'price', 'stock', 'status', 'images', 'category', 'seller']);

    expect($res->json('images.0.path'))->toBe('products/a.jpg')
        ->and($res->json('images.0.url'))->toStartWith('http')->toEndWith('products/a.jpg');
});

test('categories list', function () {
    Category::factory()->count(2)->create();
    Sanctum::actingAs(User::factory()->customer()->create());

    $this->getJson('/api/v1/categories')->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure(['data' => [['id', 'name']]]);
});
