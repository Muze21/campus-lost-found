<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_accessing_root_shows_anonymous_report_form(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Lost or found an item?');
        $response->assertSee('Phone / WhatsApp Number');
    }

    public function test_admin_accessing_dashboard_redirects_to_admin_console(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertRedirect(route('admin.dashboard'));
    }
}
