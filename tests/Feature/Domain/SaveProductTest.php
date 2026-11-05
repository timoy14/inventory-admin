<?php

use App\Actions\Products\SaveProduct;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function productData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Blue Mug',
        'description' => 'A mug',
        'category_id' => null,
        'seller_id' => User::factory()->seller()->create()->id,
        'sku' => 'SKU-'.fake()->unique()->numerify('######'),
        'price' => '9.50',
        'stock' => 10,
        'status' => 'active',
    ], $overrides);
}

test('creates product with unique slug', function () {
    $a = app(SaveProduct::class)->handle(productData());
    $b = app(SaveProduct::class)->handle(productData());

    expect($a->slug)->toBe('blue-mug')->and($b->slug)->toBe('blue-mug-2');
});

test('slug uniqueness includes soft-deleted products', function () {
    $a = app(SaveProduct::class)->handle(productData());
    $a->delete();

    $b = app(SaveProduct::class)->handle(productData());

    expect($b->slug)->toBe('blue-mug-2');
});

test('updating a product keeps its slug when the name is unchanged', function () {
    $a = app(SaveProduct::class)->handle(productData());
    $updated = app(SaveProduct::class)->handle(productData(['sku' => $a->sku, 'price' => '12.00']), $a);

    expect($updated->id)->toBe($a->id)
        ->and($updated->slug)->toBe('blue-mug')
        ->and($updated->price)->toBe('12.00');
});

test('stores uploaded images', function () {
    Storage::fake('public');

    $product = app(SaveProduct::class)->handle(productData([
        'images' => [UploadedFile::fake()->image('a.jpg')],
    ]));

    expect($product->images)->toHaveCount(1);
    Storage::disk('public')->assertExists($product->images[0]);
    expect($product->images[0])->toStartWith('products/');
});

test('removes listed images', function () {
    Storage::fake('public');

    $product = app(SaveProduct::class)->handle(productData([
        'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ]));
    [$keep, $drop] = $product->images;

    $product = app(SaveProduct::class)->handle(
        productData(['sku' => $product->sku, 'remove_images' => [$drop]]),
        $product,
    );

    expect($product->images)->toBe([$keep]);
    Storage::disk('public')->assertExists($keep);
    Storage::disk('public')->assertMissing($drop);
});

test('remove_images ignores paths that do not belong to the product', function () {
    Storage::fake('public');
    Storage::disk('public')->put('products/other.jpg', 'x');

    $product = app(SaveProduct::class)->handle(productData());
    app(SaveProduct::class)->handle(
        productData(['sku' => $product->sku, 'remove_images' => ['products/other.jpg']]),
        $product,
    );

    Storage::disk('public')->assertExists('products/other.jpg');
});

test('update with null seller_id unassigns the seller, omitting it keeps the seller', function () {
    $seller = User::factory()->seller()->create();
    $product = Product::factory()->create(['seller_id' => $seller->id]);
    $data = ['name' => $product->name, 'sku' => $product->sku, 'price' => '5.00', 'stock' => 1, 'status' => 'active'];

    app(SaveProduct::class)->handle($data, $product);
    expect($product->fresh()->seller_id)->toBe($seller->id);

    app(SaveProduct::class)->handle($data + ['seller_id' => null], $product);
    expect($product->fresh()->seller_id)->toBeNull();
});
