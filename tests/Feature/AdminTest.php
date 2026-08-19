<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_admin_can_view_reports(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Report::factory()->count(3)->create();

        $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
    }

    public function test_admin_can_close_report(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->open()->create();

        $this->actingAs($admin)->post(route('admin.reports.moderate', $report), [
            'action' => 'close',
            'reason' => 'Inappropriate content',
        ])->assertRedirect();

        $report->refresh();
        $this->assertEquals(Report::STATUS_CLOSED, $report->status);
    }

    public function test_admin_can_remove_image(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->create(['image_path' => 'reports/test.jpg']);

        $this->actingAs($admin)->post(route('admin.reports.moderate', $report), [
            'action' => 'remove_image',
            'reason' => 'Offensive image',
        ])->assertRedirect();

        $report->refresh();
        $this->assertNull($report->image_path);
    }

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.audit-logs'))->assertOk();
    }

    public function test_non_admin_cannot_moderate_reports(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $report = Report::factory()->create();

        $this->actingAs($user)->post(route('admin.reports.moderate', $report), [
            'action' => 'close',
            'reason' => 'Unauthorized attempt',
        ])->assertForbidden();
    }

    public function test_admin_moderation_requires_reason(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->create();

        $this->actingAs($admin)->post(route('admin.reports.moderate', $report), [
            'action' => 'close',
            // Missing 'reason'
        ])->assertSessionHasErrors('reason');
    }
}
