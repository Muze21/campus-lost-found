<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_browse_or_view_reports(): void
    {
        $report = Report::factory()->create();

        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.show', $report))->assertRedirect(route('login'));
        $this->get(route('reports.create'))->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_access_reports_inventory(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $report = Report::factory()->create();

        $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($user)->get(route('reports.show', $report))->assertForbidden();
        $this->actingAs($user)->get(route('reports.create'))->assertForbidden();
    }

    public function test_admin_can_create_report_with_contact_phone(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('reports.store'), [
            'type' => 'lost',
            'title' => 'Walk-in Lost Phone',
            'description' => 'A black Samsung Galaxy S24',
            'category' => 'electronics',
            'location' => 'Library',
            'contact_phone' => '081234567890',
            'date_occurred' => '2024-01-15',
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'user_id' => $admin->id,
            'title' => 'Walk-in Lost Phone',
            'type' => 'lost',
            'contact_phone' => '081234567890',
        ]);
    }

    public function test_admin_can_update_report(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->found()->create();

        $this->actingAs($admin)->put(route('reports.update', $report), [
            'title' => 'Admin Updated',
            'description' => 'Updated by admin',
            'category' => $report->category,
            'location' => $report->location,
            'contact_phone' => '081355554444',
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => 'Admin Updated',
            'contact_phone' => '081355554444',
        ]);
    }

    public function test_admin_can_mark_report_as_resolved(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->found()->create(['status' => Report::STATUS_CLAIMED]);

        $this->actingAs($admin)
            ->post(route('reports.resolve', $report))
            ->assertRedirect();

        $this->assertEquals(Report::STATUS_RESOLVED, $report->fresh()->status);
    }

    public function test_admin_can_change_report_status(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->found()->open()->create();

        $this->actingAs($admin)
            ->post(route('reports.status', $report), ['status' => 'claimed'])
            ->assertRedirect();

        $this->assertEquals(Report::STATUS_CLAIMED, $report->fresh()->status);
    }

    public function test_admin_can_close_report(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->open()->create();

        $this->actingAs($admin)
            ->delete(route('reports.destroy', $report))
            ->assertRedirect(route('admin.reports'));

        $this->assertEquals(Report::STATUS_CLOSED, $report->fresh()->status);
    }

    public function test_report_creation_validates_required_fields(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('reports.store'), [])
            ->assertSessionHasErrors(['type', 'title', 'description', 'category', 'location', 'date_occurred']);
    }

    public function test_report_rejects_future_date(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->post(route('reports.store'), [
            'type' => 'found',
            'title' => 'Test',
            'description' => 'Test',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2099-01-01',
        ])->assertSessionHasErrors('date_occurred');
    }

    public function test_report_state_transitions(): void
    {
        $report = Report::factory()->create(['status' => Report::STATUS_OPEN]);

        $this->assertTrue($report->canTransitionTo(Report::STATUS_CLAIMED));
        $this->assertTrue($report->canTransitionTo(Report::STATUS_RESOLVED));
        $this->assertTrue($report->canTransitionTo(Report::STATUS_CLOSED));

        $report->transitionTo(Report::STATUS_CLAIMED);
        $this->assertEquals(Report::STATUS_CLAIMED, $report->status);

        $this->assertTrue($report->canTransitionTo(Report::STATUS_RESOLVED));
        $this->assertFalse($report->canTransitionTo(Report::STATUS_CLAIMED));
    }

    public function test_invalid_state_transition_throws_exception(): void
    {
        $report = Report::factory()->create(['status' => Report::STATUS_CLOSED]);

        $this->expectException(\InvalidArgumentException::class);
        $report->transitionTo(Report::STATUS_OPEN);
    }
}
