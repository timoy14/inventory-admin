<?php

use App\Actions\Users\SetUserStatus;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('suspend revokes tokens', function () {
    $user = User::factory()->customer()->create();
    $user->createToken('a');
    $user->createToken('b');
    expect($user->tokens()->count())->toBe(2);

    $result = app(SetUserStatus::class)->handle($user, UserStatus::Suspended);

    expect($result->status)->toBe(UserStatus::Suspended)
        ->and($user->tokens()->count())->toBe(0);
});

test('reactivate sets active', function () {
    $user = User::factory()->seller()->suspended()->create();

    app(SetUserStatus::class)->handle($user, UserStatus::Active);

    expect($user->fresh()->status)->toBe(UserStatus::Active);
});

test('cannot suspend admin', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(SetUserStatus::class)->handle($admin, UserStatus::Suspended))
        ->toThrow(InvalidArgumentException::class);
    expect($admin->fresh()->status)->toBe(UserStatus::Active);
});
