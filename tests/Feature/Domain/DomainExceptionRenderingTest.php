<?php

use App\Exceptions\Domain\InsufficientStockException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware('web')->get('/_test/domain-error', fn () => throw new InsufficientStockException([7]));
    Route::middleware('api')->get('/api/_test/domain-error', fn () => throw new InsufficientStockException([7]));
});

test('api requests get a 422 json payload', function () {
    $this->getJson('/api/_test/domain-error')
        ->assertStatus(422)
        ->assertJson(['error' => 'insufficient_stock', 'product_ids' => [7]])
        ->assertJsonStructure(['message']);
});

test('web requests are redirected back with an error flash', function () {
    $this->from('/somewhere')->get('/_test/domain-error')
        ->assertRedirect('/somewhere')
        ->assertSessionHas('error');
});
