<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->admin()->create();

        $response = $this
            ->actingAs($user)
            ->get(route('profile.edit'));

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated()
    {
        $user = User::factory()->admin()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        // Admins stay verified on email change (R10).
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged()
    {
        $user = User::factory()->admin()->create();

        $response = $this
            ->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_account_deletion_route_is_removed()
    {
        $this->assertFalse(Route::has('profile.destroy'));

        $this->actingAs(User::factory()->admin()->create())
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertStatus(405);
    }

    public function test_non_admin_cannot_reach_kit_settings()
    {
        foreach ([User::factory()->customer()->create(), User::factory()->seller()->create()] as $user) {
            $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();
            $this->actingAs($user)->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
            $this->actingAs($user)->get(route('appearance.edit'))->assertForbidden();
            $this->actingAs($user)->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertForbidden();
        }
    }

    public function test_suspended_admin_cannot_reach_kit_settings()
    {
        $this->actingAs(User::factory()->admin()->suspended()->create())
            ->get(route('profile.edit'))
            ->assertRedirect();
    }

    public function test_admin_stays_verified_after_changing_email()
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('profile.update'), ['name' => $admin->name, 'email' => 'new-admin@example.com'])
            ->assertSessionHasNoErrors();

        $this->assertSame('new-admin@example.com', $admin->refresh()->email);
        $this->assertNotNull($admin->email_verified_at);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/settings/profile')->assertOk();
    }

    public function test_fortify_account_routes_reject_non_admins_and_suspended_admins()
    {
        $users = [
            User::factory()->customer()->create(),
            User::factory()->seller()->create(),
            User::factory()->admin()->suspended()->create(),
        ];

        foreach ($users as $user) {
            // Password freshly confirmed, so only the role/status guard can stop the request.
            $response = $this->actingAs($user)
                ->withSession(['auth.password_confirmed_at' => time()])
                ->post('/user/two-factor-authentication');
            $this->assertContains($response->getStatusCode(), [302, 403]);
            $this->assertNotSame(200, $response->getStatusCode());
            $this->assertNull($user->refresh()->two_factor_secret);
        }
    }

    public function test_login_page_still_reachable_by_guests()
    {
        $this->get('/login')->assertOk();
    }
}
