<?php

use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function validSettings(array $overrides = []): array
{
    return array_merge([
        'store_name' => 'Acme Store',
        'currency_code' => 'EUR',
        'currency_symbol' => 'E',
        'low_stock_threshold' => 12,
        'test_mode_message' => 'Testing only.',
    ], $overrides);
}

test('shows current settings', function () {
    app(Settings::class)->set(['store_name' => 'Acme', 'low_stock_threshold' => 8]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings/Index')
            ->where('values.store_name', 'Acme')
            ->where('values.low_stock_threshold', 8)
            ->where('values.currency_code', 'USD')
            ->has('values.test_mode_message')
            ->has('values.currency_symbol'));
});

test('updates settings', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), validSettings())
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(app(Settings::class)->get('low_stock_threshold'))->toBe(12)
        ->and(app(Settings::class)->get('store_name'))->toBe('Acme Store');
});

test('top bar store name updates after save', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->put(route('admin.settings.update'), validSettings());

    $this->actingAs($admin)->get(route('admin.settings.index'))
        ->assertInertia(fn (Assert $page) => $page->where('settings.store_name', 'Acme Store'));
});

test('validates currency_code length', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), validSettings(['currency_code' => 'EURO']))
        ->assertSessionHasErrors('currency_code');
});

test('currency_code must be uppercase letters', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.settings.update'), validSettings(['currency_code' => 'eur']))
        ->assertSessionHasErrors('currency_code');
    $this->actingAs($admin)->put(route('admin.settings.update'), validSettings(['currency_code' => 'E1R']))
        ->assertSessionHasErrors('currency_code');
});

test('validates the other rules', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), validSettings([$field => $value]))
        ->assertSessionHasErrors($field);
})->with([
    ['store_name', ''],
    ['store_name', str_repeat('a', 101)],
    ['currency_symbol', ''],
    ['currency_symbol', '123456'],
    ['low_stock_threshold', -1],
    ['low_stock_threshold', 1001],
    ['low_stock_threshold', 'abc'],
    ['test_mode_message', ''],
    ['test_mode_message', str_repeat('a', 501)],
]);

test('unknown fields are not stored', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->put(route('admin.settings.update'), validSettings(['evil' => 'x']));

    $this->assertDatabaseMissing('settings', ['key' => 'evil']);
});

test('non-admins cannot view or update settings', function () {
    foreach ([User::factory()->customer()->create(), User::factory()->seller()->create()] as $user) {
        $this->actingAs($user)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($user)->put(route('admin.settings.update'), validSettings())->assertForbidden();
    }
});

test('guests are redirected to login', function () {
    $this->get(route('admin.settings.index'))->assertRedirect(route('login'));
});

test('admin can change password via kit route', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password-1', $admin->refresh()->password))->toBeTrue();
});

test('kit settings pages are reachable by an admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('profile.edit'))->assertOk();
    $this->actingAs($admin)->get(route('appearance.edit'))->assertOk();
});
