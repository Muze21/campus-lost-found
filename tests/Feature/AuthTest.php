<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_staff_login_page_is_accessible(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Staff / Admin Login');
    }

    public function test_admin_can_login_and_redirect_to_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'password' => 'Password123',
            'is_admin' => true,
        ]);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'Password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_non_admin_cannot_login(): void
    {
        $regularUser = User::factory()->create([
            'password' => 'Password123',
            'is_admin' => false,
        ]);

        $this->post(route('login'), [
            'email' => $regularUser->email,
            'password' => 'Password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $admin = User::factory()->create([
            'password' => 'Password123',
            'is_admin' => true,
        ]);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'WrongPassword',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_logout(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_guest_cannot_access_profile(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_admin_can_view_and_update_profile(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('profile'))->assertOk();

        $this->actingAs($admin)->put(route('profile.update'), [
            'name' => 'Updated Admin',
            'email' => $admin->email,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'name' => 'Updated Admin']);
    }

    public function test_admin_can_change_password(): void
    {
        $admin = User::factory()->create([
            'password' => 'OldPassword123',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)->put(route('password.update'), [
            'current_password' => 'OldPassword123',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertRedirect();
    }

    public function test_password_change_requires_correct_current(): void
    {
        $admin = User::factory()->create([
            'password' => 'OldPassword123',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)->put(route('password.update'), [
            'current_password' => 'WrongPassword',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_login_rejects_missing_fields(): void
    {
        $this->post(route('login'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_forgot_password_page_is_accessible(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset Password');
    }
}
