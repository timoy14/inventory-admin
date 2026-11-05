<?php

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('admin can view dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertOk();
});

test('seller cannot view admin', function () {
    $this->actingAs(User::factory()->seller()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('customer cannot view admin', function () {
    $this->actingAs(User::factory()->customer()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('guest redirected to login', function () {
    $this->get('/admin')->assertRedirect(route('login'));
});

test('admin login redirects to the admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard', absolute: false));

    $this->assertAuthenticatedAs($admin);
});

test('legacy dashboard url redirects to the admin dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard')
        ->assertRedirect(route('admin.dashboard'));
});

test('seller cannot log in on web', function () {
    $seller = User::factory()->seller()->create();

    $this->post(route('login.store'), ['email' => $seller->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

test('customer cannot log in on web', function () {
    $customer = User::factory()->customer()->create();

    $this->post(route('login.store'), ['email' => $customer->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('suspended admin cannot log in', function () {
    $admin = User::factory()->admin()->suspended()->create();

    $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

test('non-admin with two factor never reaches the challenge', function () {
    $seller = User::factory()->seller()->withTwoFactor()->create();

    $this->post(route('login.store'), ['email' => $seller->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    $this->assertNull(session('login.id'));
});

test('passkey login is disabled', function () {
    $this->get('/passkeys/login/options')->assertNotFound();
    $this->post('/passkeys/login')->assertNotFound();
});

test('suspended admin with an existing session is logged out', function () {
    $admin = User::factory()->admin()->suspended()->create();

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('web registration is disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});

test('role middleware allows only the matching role', function () {
    Route::middleware(['web', 'auth', 'role:seller'])->get('/_role-probe', fn () => 'ok');

    $this->actingAs(User::factory()->customer()->create())->get('/_role-probe')->assertForbidden();
    $this->actingAs(User::factory()->seller()->create())->get('/_role-probe')->assertOk();
});

test('active middleware returns account_suspended json for api', function () {
    Route::middleware(['web', 'auth', 'active'])->get('/_active-probe', fn () => 'ok');

    $this->actingAs(User::factory()->customer()->suspended()->create())
        ->getJson('/_active-probe')
        ->assertForbidden()
        ->assertJson(['error' => 'account_suspended']);
});

test('AdminSeeder creates admin from env', function () {
    config(['admin.email' => 'boss@example.com', 'admin.password' => 'secret-pass-123']);

    $this->seed(AdminSeeder::class);
    $this->seed(AdminSeeder::class);

    $admin = User::where('email', 'boss@example.com')->firstOrFail();
    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->isActive())->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(User::where('email', 'boss@example.com')->count())->toBe(1);
});

test('AdminSeeder throws when credentials are missing', function () {
    config(['admin.email' => 'boss@example.com', 'admin.password' => null]);
    expect(fn () => $this->seed(AdminSeeder::class))->toThrow(RuntimeException::class, 'ADMIN_PASSWORD');

    config(['admin.email' => '', 'admin.password' => 'secret-pass-123']);
    expect(fn () => $this->seed(AdminSeeder::class))->toThrow(RuntimeException::class);

    expect(User::count())->toBe(0);
});

test('site root redirects to the admin dashboard', function () {
    $this->get('/')->assertRedirect('/admin');
});
