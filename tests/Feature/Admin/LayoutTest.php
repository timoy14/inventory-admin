<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('inertia shares flash and public settings', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('settings.store_name', 'Inventory Admin')
            ->has('settings.currency_symbol')
            ->has('flash'));
});

test('inertia shares flash messages from the session', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->withSession(['success' => 'Saved.', 'error' => 'Nope.'])
        ->get('/admin')
        ->assertInertia(fn (Assert $page) => $page
            ->where('flash.success', 'Saved.')
            ->where('flash.error', 'Nope.'));
});
