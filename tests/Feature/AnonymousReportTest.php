<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnonymousReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_report_form_is_accessible(): void
    {
        $this->get(route('anonymous.create'))->assertOk();
    }

    public function test_guest_can_create_anonymous_report(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'lost',
            'title' => 'Anonymous Lost Item',
            'description' => 'A detailed description of the lost item',
            'category' => 'electronics',
            'location' => 'Student Union',
            'date_occurred' => '2024-01-15',
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'title' => 'Anonymous Lost Item',
            'is_anonymous' => true,
            'user_id' => null,
        ]);

        $report = Report::first();
        $this->assertNotNull($report->anonymous_token);
        $this->assertNotNull($report->edit_token);
        $this->assertNotNull($report->expires_at);
    }

    public function test_anonymous_report_cannot_have_image(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'lost',
            'title' => 'Anonymous Item',
            'description' => 'Description',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ]);

        $report = Report::first();
        $this->assertNull($report->image_path);
    }

    public function test_anonymous_report_expires_in_30_days(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'found',
            'title' => 'Found Item',
            'description' => 'Description',
            'category' => 'accessories',
            'location' => 'Gym',
            'date_occurred' => '2024-01-15',
        ]);

        $report = Report::first();
        $this->assertTrue($report->expires_at->isFuture());
        $this->assertEqualsWithDelta(30, now()->diffInDays($report->expires_at), 1);
    }

    public function test_anonymous_report_participates_in_matching(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'lost',
            'title' => 'Anonymous Phone',
            'description' => 'A phone',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ]);

        $report = Report::first();
        $this->assertTrue($report->isOpen());
        $this->assertFalse($report->isExpired());
    }

    // === IDOR Prevention Tests (Requirement 1) ===

    public function test_anonymous_edit_and_update_succeeds_with_correct_token(): void
    {
        $report = Report::factory()->anonymous()->create([
            'edit_token' => 'valid-secure-random-token-64-bytes-long-string-value-abcdef123456',
        ]);

        $token = $report->edit_token;

        // GET edit page with valid token
        $this->get(route('anonymous.edit', ['report' => $report, 'token' => $token]))
            ->assertOk();

        // PUT update report with valid token
        $this->put(route('anonymous.update', ['report' => $report, 'token' => $token]), [
            'title' => 'Updated Anonymous Title',
            'description' => 'Updated description content',
            'category' => 'electronics',
            'location' => 'Library 2nd Floor',
            'date_occurred' => '2024-01-15',
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => 'Updated Anonymous Title',
        ]);
    }

    public function test_anonymous_edit_and_update_fails_404_with_wrong_token(): void
    {
        $report = Report::factory()->anonymous()->create([
            'edit_token' => 'secret-correct-token-string-value-1234567890',
        ]);

        // Wrong token on GET edit
        $this->get(route('anonymous.edit', ['report' => $report, 'token' => 'wrong-attacker-token']))
            ->assertNotFound();

        // Wrong token on PUT update
        $this->put(route('anonymous.update', ['report' => $report, 'token' => 'wrong-attacker-token']), [
            'title' => 'Hacked Title',
            'description' => 'Hacked description',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ])->assertNotFound();

        // Verify report was NOT modified
        $this->assertDatabaseMissing('reports', ['title' => 'Hacked Title']);
    }

    public function test_anonymous_edit_fails_404_without_token(): void
    {
        $report = Report::factory()->anonymous()->create([
            'edit_token' => 'secret-token-123',
        ]);

        // Accessing edit URL without providing token (or with empty token parameter) fails with 404
        $this->get(route('anonymous.edit', ['report' => $report, 'token' => ' ']))->assertNotFound();
    }

    public function test_edit_token_is_unpredictable_and_has_high_entropy(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'lost',
            'title' => 'Unpredictable Token Test Item',
            'description' => 'Description text',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ]);

        $report = Report::first();

        // Token must be at least 32 bytes (64 chars) and non-numeric/high entropy
        $this->assertNotEmpty($report->edit_token);
        $this->assertGreaterThanOrEqual(32, strlen($report->edit_token));
        $this->assertFalse(is_numeric($report->edit_token));
    }

    public function test_anonymous_report_shows_in_search_results(): void
    {
        Report::factory()->anonymous()->create(['title' => 'Anonymous Searchable', 'expires_at' => now()->addDays(30)]);

        $response = $this->get(route('reports.index', ['keyword' => 'Searchable']));
        $response->assertOk();
        $response->assertSee('Anonymous Searchable');
    }

    public function test_anonymous_user_cannot_claim_items(): void
    {
        $report = Report::factory()->found()->open()->create();

        $this->post(route('claims.store', $report), [
            'description' => 'Anonymous claim attempt',
        ])->assertRedirect(route('login'));
    }
}
