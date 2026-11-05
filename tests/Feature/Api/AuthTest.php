<?php

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'customer',
    ], $overrides);
}

test('register customer returns token', function () {
    $this->postJson('/api/v1/register', registerPayload(['phone' => '555-1234', 'shop_name' => 'Ignored']))
        ->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'phone', 'role', 'shop_name', 'status']])
        ->assertJsonPath('user.role', 'customer')
        ->assertJsonPath('user.status', 'active')
        ->assertJsonPath('user.shop_name', null);

    expect(User::where('email', 'jane@example.com')->first()->shop_name)->toBeNull();
});

test('register seller keeps shop name', function () {
    $this->postJson('/api/v1/register', registerPayload(['role' => 'seller', 'shop_name' => 'Jane Shop']))
        ->assertCreated()
        ->assertJsonPath('user.role', 'seller')
        ->assertJsonPath('user.shop_name', 'Jane Shop');
});

test('register cannot choose admin role', function () {
    $this->postJson('/api/v1/register', registerPayload(['role' => 'admin']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');

    expect(User::count())->toBe(0);
});

test('register validates unique email and password confirmation', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/v1/register', registerPayload(['password_confirmation' => 'nope']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

test('login returns token', function () {
    $user = User::factory()->customer()->create(['password' => 'secret-pass']);

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'secret-pass', 'device_name' => 'iPhone'])
        ->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'phone', 'role', 'shop_name', 'status']])
        ->assertJsonPath('user.id', $user->id);

    expect($user->tokens()->where('name', 'iPhone')->count())->toBe(1);
});

test('login with wrong credentials fails on email', function () {
    $user = User::factory()->create(['password' => 'secret-pass']);

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong', 'device_name' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'wrong', 'device_name' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('admin cannot log in via api', function () {
    $admin = User::factory()->admin()->create(['password' => 'secret-pass']);

    $this->postJson('/api/v1/login', ['email' => $admin->email, 'password' => 'secret-pass', 'device_name' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect($admin->tokens()->count())->toBe(0);
});

test('suspended user gets 403 on login and on authenticated route with an old token', function () {
    $user = User::factory()->customer()->create(['password' => 'secret-pass']);
    $token = $user->createToken('old')->plainTextToken;

    $user->forceFill(['status' => UserStatus::Suspended])->save();

    $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'secret-pass', 'device_name' => 'x'])
        ->assertForbidden()
        ->assertJsonPath('error', 'account_suspended');

    expect($user->tokens()->where('name', 'x')->count())->toBe(0);

    $this->withToken($token)->getJson('/api/v1/me')
        ->assertForbidden()
        ->assertJsonPath('error', 'account_suspended');
});

test('me returns the user resource', function () {
    $user = User::factory()->seller()->create(['shop_name' => 'Shop']);
    $token = $user->createToken('d')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/me')
        ->assertOk()
        ->assertExactJson(['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => 'seller', 'shop_name' => 'Shop', 'status' => 'active']);

    $this->app['auth']->forgetGuards();
    $this->withoutToken()->getJson('/api/v1/me')->assertUnauthorized();
});

test('logout revokes token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('d')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
});

test('old kit user route is gone', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')->getJson('/api/user')->assertNotFound();
});

test('throttle middleware is applied to api v1 routes', function () {
    $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1/'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        expect($route->gatherMiddleware())->toContain('throttle:api');
    }

    foreach (['api/v1/login', 'api/v1/register'] as $uri) {
        expect(Route::getRoutes()->match(Request::create('/'.$uri, 'POST'))->gatherMiddleware())->toContain('throttle:auth');
    }
});

test('login is rate limited after repeated attempts', function () {
    RateLimiter::clear('auth');

    foreach (range(1, 6) as $i) {
        $this->postJson('/api/v1/login', ['email' => 'x@example.com', 'password' => 'bad', 'device_name' => 'x'])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/login', ['email' => 'x@example.com', 'password' => 'bad', 'device_name' => 'x'])
        ->assertStatus(429);
});
