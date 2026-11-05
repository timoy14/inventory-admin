<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('order view and cancel rules', function () {
    $owner = User::factory()->customer()->create();
    $other = User::factory()->customer()->create();
    $admin = User::factory()->admin()->create();
    $pending = Order::factory()->for($owner, 'customer')->pending()->create();
    $paid = Order::factory()->for($owner, 'customer')->paid()->create();

    expect($owner->can('view', $pending))->toBeTrue()
        ->and($admin->can('view', $pending))->toBeTrue()
        ->and($other->can('view', $pending))->toBeFalse()
        ->and($owner->can('cancel', $pending))->toBeTrue()
        ->and($owner->can('cancel', $paid))->toBeFalse()
        ->and($other->can('cancel', $pending))->toBeFalse()
        ->and($admin->can('cancel', $paid))->toBeTrue();
});
