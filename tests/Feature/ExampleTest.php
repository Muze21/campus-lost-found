<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_accessing_root_shows_login_page(): void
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
}
