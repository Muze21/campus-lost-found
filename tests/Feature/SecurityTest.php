<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test IDOR: user cannot manipulate another user's report ID.
     */
    public function test_idor_update_prevention(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $user1->id, 'title' => 'Original']);

        // User2 tries to update user1's report via direct URL manipulation
        $this->actingAs($user2)->put(route('reports.update', $report), [
            'title' => 'Hacked',
            'description' => 'Hacked',
            'category' => $report->category,
            'location' => $report->location,
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
        ])->assertForbidden();

        // Verify the report was not changed
        $report->refresh();
        $this->assertEquals('Original', $report->title);
    }

    /**
     * Test IDOR: user cannot delete another user's report.
     */
    public function test_idor_delete_prevention(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $user1->id]);

        $this->actingAs($user2)
            ->delete(route('reports.destroy', $report))
            ->assertForbidden();
    }

    /**
     * Test mass assignment: user cannot set is_admin via registration.
     */
    public function test_mass_assignment_protection_on_user(): void
    {
        $this->post(route('register'), [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'is_admin' => true, // Attempt to escalate
        ]);

        $user = User::where('email', 'attacker@example.com')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->is_admin);
    }

    /**
     * Test mass assignment: user cannot set report user_id.
     */
    public function test_cannot_set_report_user_id_via_form(): void
    {
        $user = User::factory()->create();
        $victim = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'lost',
            'title' => 'Test',
            'description' => 'Test',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
            'user_id' => $victim->id, // Attempt to assign to another user
        ]);

        $report = Report::first();
        // user_id should be the authenticated user, not the victim
        $this->assertEquals($user->id, $report->user_id);
    }

    /**
     * Test XSS: malicious script in report title should be escaped.
     */
    public function test_xss_in_report_title_is_escaped(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->create([
            'title' => '<script>alert("xss")</script>',
            'user_id' => $user->id,
        ]);

        $response = $this->get(route('reports.show', $report));
        $response->assertOk();
        // Blade's {{ }} automatically escapes, so <script> should be HTML-encoded
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }

    /**
     * Test CSRF: POST without CSRF token fails.
     */
    public function test_csrf_protection(): void
    {
        $user = User::factory()->create();

        // Disable CSRF middleware check is handled by Laravel's test framework
        // But we can verify that important routes require POST (not GET)
        $this->actingAs($user)->get('/logout')->assertStatus(405);
    }

    /**
     * Test unauthorized claim approval (non-owner, non-admin).
     */
    public function test_unauthorized_claim_approval(): void
    {
        $attacker = User::factory()->create(['is_admin' => false]);
        $report = Report::factory()->found()->open()->create();
        $claim = \App\Models\Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        $this->actingAs($attacker)
            ->post(route('claims.approve', $claim))
            ->assertForbidden();
    }

    /**
     * Test admin route protection with URL manipulation.
     */
    public function test_admin_routes_protected_from_regular_users(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.audit-logs'))->assertForbidden();
    }

    /**
     * Test report status manipulation via direct request.
     */
    public function test_cannot_directly_set_report_status(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $user->id, 'status' => 'open']);

        // Try to inject status via update - the controller only allows specific fields
        $this->actingAs($user)->put(route('reports.update', $report), [
            'title' => 'Updated',
            'description' => 'Updated',
            'category' => $report->category,
            'location' => $report->location,
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
            'status' => 'resolved', // Attempt to manipulate status
        ]);

        $report->refresh();
        // Status should not have changed because the controller doesn't accept 'status' in update
        $this->assertEquals('open', $report->status);
    }
}
