<?php

use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('returns defaults', function () {
    $settings = app(Settings::class);

    expect($settings->get('low_stock_threshold'))->toBe(5)
        ->and($settings->get('test_mode_message'))->toBe('This is a testing site only. No real payment will be taken.')
        ->and($settings->get('currency_code'))->toBe('USD')
        ->and($settings->get('store_name'))->toBe(config('app.name'));
});

test('set persists and busts cache', function () {
    $settings = app(Settings::class);

    expect($settings->get('store_name'))->toBe(config('app.name'));

    $settings->set(['store_name' => 'Acme', 'low_stock_threshold' => '9']);

    expect($settings->get('store_name'))->toBe('Acme')
        ->and($settings->get('low_stock_threshold'))->toBe(9)
        ->and($settings->all()['store_name'])->toBe('Acme');
    $this->assertDatabaseHas('settings', ['key' => 'store_name', 'value' => 'Acme']);
});

test('public() exposes only the four public keys', function () {
    expect(array_keys(app(Settings::class)->public()))
        ->toEqualCanonicalizing(['store_name', 'currency_code', 'currency_symbol', 'test_mode_message']);
});

test('settings is a singleton', function () {
    expect(app(Settings::class))->toBe(app(Settings::class));
});

test('set ignores keys that are not in the defaults', function () {
    $settings = app(Settings::class);

    $settings->set(['store_name' => 'Acme', 'evil_key' => 'x']);

    expect($settings->all())->not->toHaveKey('evil_key')
        ->and($settings->get('store_name'))->toBe('Acme');
    $this->assertDatabaseMissing('settings', ['key' => 'evil_key']);
});

test('set writes are atomic', function () {
    $settings = app(Settings::class);
    $settings->set(['store_name' => 'Before']);

    // Make the second write fail: a value that cannot be cast to string.
    try {
        $settings->set(['store_name' => 'After', 'currency_code' => []]);
    } catch (Throwable) {
    }

    $this->assertDatabaseHas('settings', ['key' => 'store_name', 'value' => 'Before']);
    expect($settings->get('store_name'))->toBe('Before');
});
