<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function sellerPayload(array $o = []): array
{
    return array_merge(['name' => 'Widget', 'sku' => 'W-1', 'price' => '9.5', 'stock' => 3, 'status' => 'active'], $o);
}

test('customer cannot access seller routes', function () {
    Sanctum::actingAs(User::factory()->customer()->create());

    $this->getJson('/api/v1/seller/products')->assertForbidden();
    $this->postJson('/api/v1/seller/products', sellerPayload())->assertForbidden();
    $this->getJson('/api/v1/seller/orders')->assertForbidden();
});

test('seller creates product live immediately in catalog and seller_id is forced', function () {
    $seller = User::factory()->seller()->create();
    $other = User::factory()->seller()->create();
    Sanctum::actingAs($seller);

    $id = $this->postJson('/api/v1/seller/products', sellerPayload(['seller_id' => $other->id]))
        ->assertCreated()
        ->assertJsonPath('price', '9.50')
        ->assertJsonPath('seller.id', $seller->id)
        ->json('id');

    expect(Product::find($id)->seller_id)->toBe($seller->id);
    $this->getJson('/api/v1/products/'.$id)->assertOk();
});

test('seller update cannot reassign seller_id', function () {
    $seller = User::factory()->seller()->create();
    $other = User::factory()->seller()->create();
    $p = Product::factory()->create(['seller_id' => $seller->id]);
    Sanctum::actingAs($seller);

    $this->putJson('/api/v1/seller/products/'.$p->id, sellerPayload(['sku' => $p->sku, 'seller_id' => $other->id]))->assertOk();

    expect($p->fresh()->seller_id)->toBe($seller->id);
});

test('seller update with seller_id null still keeps the seller', function () {
    $seller = User::factory()->seller()->create();
    $p = Product::factory()->create(['seller_id' => $seller->id]);
    Sanctum::actingAs($seller);

    $this->putJson('/api/v1/seller/products/'.$p->id, sellerPayload(['sku' => $p->sku, 'seller_id' => null]))->assertOk();

    expect($p->fresh()->seller_id)->toBe($seller->id);
});

test('seller index lists only own non-deleted products in any status', function () {
    $seller = User::factory()->seller()->create();
    $mine = Product::factory()->create(['seller_id' => $seller->id]);
    $inactive = Product::factory()->inactive()->create(['seller_id' => $seller->id]);
    Product::factory()->create(['seller_id' => $seller->id])->delete();
    Product::factory()->create();
    Sanctum::actingAs($seller);

    $res = $this->getJson('/api/v1/seller/products')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonStructure(['data', 'links', 'meta']);

    expect(collect($res->json('data'))->pluck('id')->all())->toEqualCanonicalizing([$mine->id, $inactive->id]);
});

test('seller cannot update, show or delete another seller product', function () {
    $p = Product::factory()->create();
    Sanctum::actingAs(User::factory()->seller()->create());

    $this->getJson('/api/v1/seller/products/'.$p->id)->assertForbidden();
    $this->putJson('/api/v1/seller/products/'.$p->id, sellerPayload())->assertForbidden();
    $this->putJson('/api/v1/seller/products/'.$p->id, [])->assertForbidden();
    $this->deleteJson('/api/v1/seller/products/'.$p->id)->assertForbidden();

    expect($p->fresh()->trashed())->toBeFalse();
});

test('seller deletes own product (soft) and then gets 404', function () {
    $seller = User::factory()->seller()->create();
    $p = Product::factory()->create(['seller_id' => $seller->id]);
    Sanctum::actingAs($seller);

    $this->deleteJson('/api/v1/seller/products/'.$p->id)->assertNoContent();
    expect(Product::withTrashed()->find($p->id)->trashed())->toBeTrue();

    $this->getJson('/api/v1/seller/products/'.$p->id)->assertNotFound();
    $this->deleteJson('/api/v1/seller/products/'.$p->id)->assertNotFound();
});

test('seller sku must be unique including soft-deleted', function () {
    $seller = User::factory()->seller()->create();
    Product::factory()->create(['sku' => 'DUP'])->delete();
    Sanctum::actingAs($seller);

    $this->postJson('/api/v1/seller/products', sellerPayload(['sku' => 'DUP']))
        ->assertUnprocessable()->assertJsonValidationErrors('sku');
});

test('seller image upload, absolute urls, and multipart PUT update', function () {
    Storage::fake('public', ['url' => 'http://localhost/storage']);
    $seller = User::factory()->seller()->create();
    Sanctum::actingAs($seller);

    $res = $this->post('/api/v1/seller/products', sellerPayload([
        'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
    ]), ['Accept' => 'application/json'])->assertCreated();

    expect($res->json('images'))->toHaveCount(2);
    expect($res->json('images.0.url'))->toStartWith('http');

    $id = $res->json('id');
    // The client learns removable paths from a GET, not from the database.
    $first = $this->getJson('/api/v1/seller/products/'.$id)->assertOk()->json('images.0.path');
    expect($first)->toBe(Product::find($id)->images[0])->toStartWith('products/');

    $this->post('/api/v1/seller/products/'.$id, sellerPayload([
        '_method' => 'PUT',
        'name' => 'Renamed',
        'images' => [UploadedFile::fake()->image('c.jpg')],
        'remove_images' => [$first],
    ]), ['Accept' => 'application/json'])->assertOk()->assertJsonPath('name', 'Renamed')->assertJsonCount(2, 'images');

    $fresh = Product::find($id);
    expect($fresh->images)->toHaveCount(2)->not->toContain($first);
    Storage::disk('public')->assertMissing($first);
});

test('seller image total capped at 5', function () {
    Storage::fake('public');
    Sanctum::actingAs(User::factory()->seller()->create());

    $images = array_map(fn ($i) => UploadedFile::fake()->image("$i.jpg"), range(1, 6));

    $this->post('/api/v1/seller/products', sellerPayload(['images' => $images]), ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('images');
});
