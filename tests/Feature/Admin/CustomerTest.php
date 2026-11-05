<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('index lists only customers with aggregates', function () {
    $customer = User::factory()->customer()->create();
    User::factory()->seller()->create();
    Order::factory()->for($customer, 'customer')->paid()->create(['total' => '10.50']);
    Order::factory()->for($customer, 'customer')->completed()->create(['total' => '4.25']);
    Order::factory()->for($customer, 'customer')->cancelled()->create(['total' => '99.00']);

    $this->get('/admin/customers')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/customers/Index')
        ->has('customers.data', 1)
        ->where('customers.data.0.id', $customer->id)
        ->where('customers.data.0.orders_count', 3)
        ->where('customers.data.0.total_spent', '14.75')
        ->has('customers.data.0', fn (Assert $row) => $row
            ->hasAll(['id', 'name', 'email', 'phone', 'status', 'created_at', 'orders_count', 'total_spent']))
        ->has('filters'));
});

test('index paginates 15 per page', function () {
    User::factory()->customer()->count(17)->create();

    $this->get('/admin/customers')->assertInertia(fn (Assert $page) => $page
        ->has('customers.data', 15)->where('customers.total', 17));
});

test('search matches name or email and status filters', function () {
    User::factory()->customer()->create(['name' => 'Alice Zed', 'email' => 'a@example.com']);
    User::factory()->customer()->create(['name' => 'Bob', 'email' => 'zed@example.com']);
    User::factory()->customer()->create(['name' => 'Carol', 'email' => 'c@example.com', 'status' => 'suspended']);

    $this->get('/admin/customers?search=zed')->assertInertia(fn (Assert $page) => $page
        ->has('customers.data', 2)->where('filters.search', 'zed'));
    $this->get('/admin/customers?status=suspended')->assertInertia(fn (Assert $page) => $page
        ->has('customers.data', 1)->where('customers.data.0.name', 'Carol'));
});

test('show totals count only revenue orders', function () {
    $customer = User::factory()->customer()->create();
    Order::factory()->for($customer, 'customer')->paid()->create(['total' => '20.00']);
    Order::factory()->for($customer, 'customer')->pending()->create(['total' => '50.00']);
    Order::factory()->for($customer, 'customer')->cancelled()->create(['total' => '70.00']);

    $this->get("/admin/customers/{$customer->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/customers/Show')
        ->where('user.id', $customer->id)
        ->where('total_spent', '20.00')
        ->has('orders', 3));
});

test('show limits orders to latest 20', function () {
    $customer = User::factory()->customer()->create();
    Order::factory()->for($customer, 'customer')->count(22)->create();

    $this->get("/admin/customers/{$customer->id}")->assertInertia(fn (Assert $page) => $page
        ->has('orders', 20));
});

test('update saves and ignores shop_name', function () {
    $customer = User::factory()->customer()->create();

    $this->put("/admin/customers/{$customer->id}", [
        'name' => 'New Name', 'email' => 'new@example.com', 'phone' => '555', 'shop_name' => 'Sneaky',
    ])->assertRedirect(route('admin.customers.show', $customer))->assertSessionHas('success');

    $customer->refresh();
    expect($customer->name)->toBe('New Name')->and($customer->phone)->toBe('555')->and($customer->shop_name)->toBeNull();
});

test('update validates and cannot change role, status or password', function () {
    $customer = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();
    $hash = $customer->password;

    $this->put("/admin/customers/{$customer->id}", ['name' => '', 'email' => $other->email])
        ->assertSessionHasErrors(['name', 'email']);

    $this->put("/admin/customers/{$customer->id}", [
        'name' => 'X', 'email' => $customer->email, 'role' => 'admin', 'status' => 'suspended', 'password' => 'hacked-pass-1',
    ])->assertRedirect();

    $customer->refresh();
    expect($customer->role->value)->toBe('customer')->and($customer->status->value)->toBe('active')
        ->and($customer->password)->toBe($hash);
});

test('suspend sets status and revokes tokens, activate restores', function () {
    $customer = User::factory()->customer()->create();
    $customer->createToken('a');

    $this->from('/admin/customers')->patch("/admin/customers/{$customer->id}/status", ['status' => 'suspended'])
        ->assertRedirect('/admin/customers')->assertSessionHas('success');

    expect($customer->fresh()->status->value)->toBe('suspended')->and($customer->tokens()->count())->toBe(0);

    $this->patch("/admin/customers/{$customer->id}/status", ['status' => 'active'])->assertRedirect();
    expect($customer->fresh()->status->value)->toBe('active');
});

test('status rejects invalid values', function () {
    $customer = User::factory()->customer()->create();

    $this->patch("/admin/customers/{$customer->id}/status", ['status' => 'banned'])->assertSessionHasErrors('status');
    $this->patch("/admin/customers/{$customer->id}/status")->assertSessionHasErrors('status');
});

test('seller and admin ids on customer routes 404', function () {
    $seller = User::factory()->seller()->create();
    $admin = User::factory()->admin()->create();

    foreach ([$seller, $admin] as $u) {
        $this->get("/admin/customers/{$u->id}")->assertNotFound();
        $this->get("/admin/customers/{$u->id}/edit")->assertNotFound();
        $this->put("/admin/customers/{$u->id}", ['name' => 'x', 'email' => 'x@example.com'])->assertNotFound();
        $this->patch("/admin/customers/{$u->id}/status", ['status' => 'suspended'])->assertNotFound();
    }
    expect($seller->fresh()->status->value)->toBe('active');
});

test('non-admins cannot reach customer routes', function () {
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer);

    $this->get('/admin/customers')->assertForbidden();
    $this->patch("/admin/customers/{$customer->id}/status", ['status' => 'suspended'])->assertForbidden();
});
