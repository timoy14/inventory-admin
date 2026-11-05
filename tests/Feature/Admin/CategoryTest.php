<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('index lists categories with product counts', function () {
    $cat = Category::factory()->create();
    Product::factory()->count(2)->create(['category_id' => $cat->id]);

    $this->get('/admin/categories')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/categories/Index')
        ->has('categories', 1)
        ->where('categories.0.products_count', 2));
});

test('store creates a category with a unique slug', function () {
    $this->post('/admin/categories', ['name' => 'Home Decor'])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect(Category::where('name', 'Home Decor')->value('slug'))->toBe('home-decor');
});

test('slug stays unique when names slugify the same', function () {
    Category::factory()->create(['name' => 'Home Decor', 'slug' => 'home-decor']);

    $this->post('/admin/categories', ['name' => 'Home-Decor'])->assertSessionHasNoErrors();

    expect(Category::where('name', 'Home-Decor')->value('slug'))->toBe('home-decor-2');
});

test('name is required and unique', function () {
    Category::factory()->create(['name' => 'Toys']);

    $this->post('/admin/categories', [])->assertSessionHasErrors('name');
    $this->post('/admin/categories', ['name' => 'Toys'])->assertSessionHasErrors('name');
});

test('update renames and may keep its own name', function () {
    $cat = Category::factory()->create(['name' => 'Toys', 'slug' => 'toys']);

    $this->put("/admin/categories/{$cat->id}", ['name' => 'Toys'])->assertSessionHasNoErrors();
    $this->put("/admin/categories/{$cat->id}", ['name' => 'Games'])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect($cat->fresh())->name->toBe('Games')->slug->toBe('games');
});

test('update rejects another categorys name', function () {
    Category::factory()->create(['name' => 'Toys']);
    $cat = Category::factory()->create(['name' => 'Books']);

    $this->put("/admin/categories/{$cat->id}", ['name' => 'Toys'])->assertSessionHasErrors('name');
});

test('destroy removes the category', function () {
    $cat = Category::factory()->create();

    $this->delete("/admin/categories/{$cat->id}")->assertSessionHas('success');

    $this->assertModelMissing($cat);
});

test('destroy nulls product category', function () {
    $cat = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $cat->id]);

    $this->delete("/admin/categories/{$cat->id}");

    expect($product->fresh()->category_id)->toBeNull();
});

test('non-admin forbidden', function () {
    $this->actingAs(User::factory()->customer()->create());

    $this->get('/admin/categories')->assertForbidden();
    $this->post('/admin/categories', ['name' => 'X'])->assertForbidden();
});
