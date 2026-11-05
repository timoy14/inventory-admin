<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('returns four keys without auth', function () {
    $response = $this->getJson('/api/v1/settings/public')->assertOk();

    expect(array_keys($response->json()))->toEqualCanonicalizing(['store_name', 'currency_code', 'currency_symbol', 'test_mode_message']);
    $response->assertJsonPath('test_mode_message', 'This is a testing site only. No real payment will be taken.');
});
