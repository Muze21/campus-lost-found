<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_update_or_delete_reports(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $report = Report::factory()->create(['title' => 'Original']);

        $this->actingAs($user)->put(route('reports.update', $report), [
            'title' => 'Hacked',
            'description' => 'Hacked',
            'category' => $report->category,
            'location' => $report->location,
            'contact_phone' => '081234567890',
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
        ])->assertForbidden();

        $this->actingAs($user)->delete(route('reports.destroy', $report))->assertForbidden();

        $this->assertEquals('Original', $report->fresh()->title);
    }

    public function test_public_pages_never_leak_existing_items_or_phone_numbers(): void
    {
        Report::factory()->lost()->create([
            'title' => 'Confidential Rolex Watch',
            'contact_phone' => '081288887777',
        ]);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertDontSee('Confidential Rolex Watch');
        $response->assertDontSee('081288887777');
    }

    public function test_xss_in_report_title_is_escaped_for_admin(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->create([
            'title' => '<script>alert("xss")</script>',
        ]);

        $response = $this->actingAs($admin)->get(route('reports.show', $report));
        $response->assertOk();
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_logout_requires_post_method(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/logout')->assertStatus(405);
    }

    public function test_admin_routes_protected_from_regular_users(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.audit-logs'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
    }

    public function test_cannot_directly_set_report_status_via_update(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->found()->create(['status' => 'open']);

        $this->actingAs($admin)->put(route('reports.update', $report), [
            'title' => 'Updated',
            'description' => 'Updated',
            'category' => $report->category,
            'location' => $report->location,
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
            'status' => 'resolved',
        ]);

        $this->assertEquals('open', $report->fresh()->status);
    }
}
