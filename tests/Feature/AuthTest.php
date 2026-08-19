<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // === Root Route & Guest Redirects ===

    public function test_root_route_shows_login_for_guest(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Sign In');
    }

    public function test_authenticated_user_accessing_root_redirects_to_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    // === Registration ===

    public function test_registration_page_is_accessible(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_user_can_register(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
    }

    public function test_registration_requires_valid_email(): void
    {
        $this->post(route('register'), [
            'name' => 'Test',
            'email' => 'not-an-email',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_registration_requires_password_confirmation(): void
    {
        $this->post(route('register'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Different123',
        ])->assertSessionHasErrors('password');
    }

    public function test_registration_prevents_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register'), [
            'name' => 'Test',
            'email' => 'taken@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('email');
    }

    // === Login ===

    public function test_login_page_is_accessible(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'Password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'Password123']);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'WrongPassword',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    // === Logout ===

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // === Profile ===

    public function test_guest_cannot_access_profile(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_user_can_view_profile(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('profile'))->assertOk();
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'New Name',
            'email' => $user->email,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name']);
    }

    // === Password ===

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123']);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'OldPassword123',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertRedirect();
    }

    public function test_password_change_requires_correct_current(): void
    {
        $user = User::factory()->create(['password' => 'OldPassword123']);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'WrongPassword',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertSessionHasErrors('current_password');
    }

    // === Input validation ===

    public function test_registration_rejects_weak_password(): void
    {
        $this->post(route('register'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => '1234', // too short, no letters
            'password_confirmation' => '1234',
        ])->assertSessionHasErrors('password');
    }

    public function test_login_rejects_missing_fields(): void
    {
        $this->post(route('login'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }
}
