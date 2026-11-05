<?php

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function payload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Blue Mug',
        'description' => 'A mug',
        'category_id' => null,
        'seller_id' => User::factory()->seller()->create()->id,
        'sku' => 'MUG-001',
        'price' => '12.50',
        'stock' => 7,
        'status' => 'active',
    ], $overrides);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

test('index lists and paginates', function () {
    Product::factory()->count(20)->create();

    $this->get('/admin/products')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/Index')
            ->has('products.data', 15)
            ->where('products.total', 20)
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc')
            ->has('categories')
            ->has('sellers'));
});

test('index row exposes first image url or null', function () {
    Product::factory()->create(['images' => ['products/a.jpg', 'products/b.jpg']]);

    $this->get('/admin/products')->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.image_url', Storage::disk('public')->url('products/a.jpg'))
        ->has('products.data.0', fn (Assert $row) => $row
            ->hasAll(['id', 'name', 'sku', 'price', 'stock', 'status', 'category', 'seller', 'image_url'])));

    Product::query()->delete();
    Product::factory()->create();
    $this->get('/admin/products')->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.image_url', null));
});

test('search filters by name or sku', function () {
    Product::factory()->create(['name' => 'Alpha Lamp', 'sku' => 'ZZZ-1']);
    Product::factory()->create(['name' => 'Beta Chair', 'sku' => 'LAMP-9']);
    Product::factory()->create(['name' => 'Gamma Desk', 'sku' => 'QQQ-3']);

    $this->get('/admin/products?search=lamp')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 2)
        ->where('filters.search', 'lamp'));
});

test('search treats underscore, percent and backslash literally', function () {
    $under = Product::factory()->create(['name' => 'Under', 'sku' => 'AB_12']);
    $other = Product::factory()->create(['name' => 'Other', 'sku' => 'ABX12']);
    $pct = Product::factory()->create(['name' => '50% Off', 'sku' => 'PCT-1']);
    $slash = Product::factory()->create(['name' => 'Back\\slash', 'sku' => 'BS-1']);

    $this->get('/admin/products?search=AB_12')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)->where('products.data.0.id', $under->id));
    $this->get('/admin/products?search=%25')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)->where('products.data.0.id', $pct->id));
    $this->get('/admin/products?search='.urlencode('\\'))->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)->where('products.data.0.id', $slash->id));
});

test('stock=low filter uses threshold and stock=out finds zero', function () {
    Product::factory()->create(['stock' => 3]);
    Product::factory()->create(['stock' => 5]);
    Product::factory()->create(['stock' => 6]);
    Product::factory()->create(['stock' => 0]);

    $this->get('/admin/products?stock=low')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 2));
    $this->get('/admin/products?stock=out')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)
        ->where('products.data.0.stock', 0));
});

test('category, seller and status filters apply', function () {
    $cat = Category::factory()->create();
    $mine = Product::factory()->create(['category_id' => $cat->id]);
    Product::factory()->inactive()->create();
    Product::factory()->create();

    $this->get('/admin/products?category_id='.$cat->id)->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1)->where('products.data.0.id', $mine->id));
    $this->get('/admin/products?seller_id='.$mine->seller_id)->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1));
    $this->get('/admin/products?status=inactive')->assertInertia(fn (Assert $page) => $page
        ->has('products.data', 1));
});

test('sort is whitelisted with a safe fallback', function () {
    Product::factory()->create(['price' => 30]);
    Product::factory()->create(['price' => 10]);

    $this->get('/admin/products?sort=price&direction=asc')->assertInertia(fn (Assert $page) => $page
        ->where('products.data.0.price', '10.00')
        ->where('filters.sort', 'price'));

    $this->get('/admin/products?sort=password&direction=sideways')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc'));
});

test('create form renders', function () {
    $this->get('/admin/products/create')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/Form')
            ->where('product', null)
            ->has('categories')->has('sellers'));
});

test('store creates product and redirects with success flash', function () {
    Storage::fake('public');

    $this->post('/admin/products', payload([
        'images' => [UploadedFile::fake()->image('a.jpg')],
    ]))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success');

    $product = Product::where('sku', 'MUG-001')->firstOrFail();
    expect($product->images)->toHaveCount(1);
    Storage::disk('public')->assertExists($product->images[0]);
});

test('store validates required fields', function () {
    $this->post('/admin/products', [])->assertSessionHasErrors(['name', 'sku', 'price', 'stock', 'status']);
    $this->post('/admin/products', payload(['price' => -1, 'stock' => -1, 'status' => 'bogus']))
        ->assertSessionHasErrors(['price', 'stock', 'status']);
});

test('seller_id must be a seller', function () {
    $this->post('/admin/products', payload(['seller_id' => User::factory()->customer()->create()->id]))
        ->assertSessionHasErrors('seller_id');
});

test('store validates duplicate sku', function () {
    Product::factory()->create(['sku' => 'MUG-001']);

    $this->post('/admin/products', payload())->assertSessionHasErrors('sku');
});

test('sku of a soft-deleted product is a validation error, not a db exception', function () {
    Product::factory()->create(['sku' => 'MUG-001'])->delete();

    $this->post('/admin/products', payload())->assertSessionHasErrors('sku');
});

test('update may keep its own sku', function () {
    $product = Product::factory()->create(['sku' => 'KEEP-1']);

    $this->put("/admin/products/{$product->id}", payload(['sku' => 'KEEP-1', 'name' => 'Renamed']))
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success');

    expect($product->fresh()->name)->toBe('Renamed');
});

test('admin update with no seller makes it a store product', function () {
    $product = Product::factory()->create(['sku' => 'KEEP-2']);

    $this->put("/admin/products/{$product->id}", payload(['sku' => 'KEEP-2', 'seller_id' => '']))
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->seller_id)->toBeNull();
});

test('update rejects another products sku', function () {
    Product::factory()->create(['sku' => 'TAKEN']);
    $product = Product::factory()->create();

    $this->put("/admin/products/{$product->id}", payload(['sku' => 'TAKEN']))
        ->assertSessionHasErrors('sku');
});

test('edit form renders with image urls', function () {
    $product = Product::factory()->create(['images' => ['products/a.jpg']]);

    $this->get("/admin/products/{$product->id}/edit")->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/products/Form')
            ->where('product.id', $product->id)
            ->where('product.images.0.path', 'products/a.jpg')
            ->where('product.images.0.url', Storage::disk('public')->url('products/a.jpg')));
});

test('images are capped at 5 total counting existing minus removed', function () {
    Storage::fake('public');
    $paths = collect(range(1, 4))->map(fn ($i) => "products/e{$i}.jpg")->all();
    $product = Product::factory()->create(['images' => $paths]);

    $this->put("/admin/products/{$product->id}", payload([
        'sku' => $product->sku,
        'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ]))->assertSessionHasErrors('images');

    $this->put("/admin/products/{$product->id}", payload([
        'sku' => $product->sku,
        'remove_images' => ['products/e1.jpg'],
        'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ]))->assertSessionHasNoErrors();

    expect($product->fresh()->images)->toHaveCount(5);
});

test('remove_images must be strings', function () {
    $product = Product::factory()->create();

    $this->put("/admin/products/{$product->id}", payload([
        'sku' => $product->sku,
        'remove_images' => [['x']],
    ]))->assertSessionHasErrors('remove_images.0');
});

test('oversized and non-image uploads are rejected', function () {
    Storage::fake('public');

    $this->post('/admin/products', payload(['images' => [UploadedFile::fake()->image('a.jpg')->size(3000)]]))
        ->assertSessionHasErrors('images.0');
    $this->post('/admin/products', payload(['images' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]]))
        ->assertSessionHasErrors('images.0');
});

test('destroy soft deletes', function () {
    $product = Product::factory()->create();

    $this->delete("/admin/products/{$product->id}")
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHas('success');

    $this->assertSoftDeleted($product);
});

test('stock endpoint updates stock', function () {
    $product = Product::factory()->create(['stock' => 5]);

    $this->patch("/admin/products/{$product->id}/stock", ['stock' => 42])->assertRedirect();
    expect($product->fresh()->stock)->toBe(42);

    $this->patch("/admin/products/{$product->id}/stock", ['stock' => -1])->assertSessionHasErrors('stock');
    $this->patch("/admin/products/{$product->id}/stock", ['stock' => 'x'])->assertSessionHasErrors('stock');
    expect($product->fresh()->stock)->toBe(42);
});

test('non-admin forbidden', function () {
    $product = Product::factory()->create();
    $this->actingAs(User::factory()->seller()->create());

    $this->get('/admin/products')->assertForbidden();
    $this->post('/admin/products', payload())->assertForbidden();
    $this->delete("/admin/products/{$product->id}")->assertForbidden();
    $this->patch("/admin/products/{$product->id}/stock", ['stock' => 1])->assertForbidden();
    expect($product->fresh()->status)->toBe(ProductStatus::Active);
});
