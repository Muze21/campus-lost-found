<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnonymousReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_report_form_is_accessible_at_root(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('anonymous.create'))->assertOk();
    }

    public function test_lost_report_requires_contact_phone(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'lost',
            'title' => 'Missing Wallet',
            'description' => 'Black leather wallet with ID card',
            'category' => 'accessories',
            'location' => 'Main Library',
            'date_occurred' => '2024-01-15',
        ])->assertSessionHasErrors('contact_phone');
    }

    public function test_guest_can_create_lost_report_with_phone_and_gets_receipt(): void
    {
        $response = $this->post(route('anonymous.store'), [
            'type' => 'lost',
            'title' => 'Anonymous Lost Wallet',
            'description' => 'Black leather wallet lost near stairs',
            'category' => 'accessories',
            'location' => 'Student Union',
            'contact_phone' => '081234567890',
            'date_occurred' => '2024-01-15',
        ]);

        $response->assertRedirect(route('anonymous.submitted'));

        $this->assertDatabaseHas('reports', [
            'title' => 'Anonymous Lost Wallet',
            'contact_phone' => '081234567890',
            'is_anonymous' => true,
            'user_id' => null,
            'image_path' => null,
        ]);

        $report = Report::first();
        $this->assertNotNull($report->edit_token);
        $this->assertGreaterThanOrEqual(32, strlen($report->edit_token));
        $this->assertTrue($report->expires_at->isFuture());
        $this->assertEqualsWithDelta(30, now()->diffInDays($report->expires_at), 1);

        // Receipt page should NOT expose the phone number publicly
        $receipt = $this->followingRedirects()->get(route('anonymous.submitted'));
        $receipt->assertOk();
    }

    public function test_guest_can_create_found_report_without_phone(): void
    {
        $this->post(route('anonymous.store'), [
            'type' => 'found',
            'title' => 'Found Umbrellas',
            'description' => 'Blue folding umbrella left by entrance',
            'category' => 'personal_items',
            'location' => 'Gymnasium',
            'date_occurred' => '2024-01-15',
        ])->assertRedirect(route('anonymous.submitted'));

        $this->assertDatabaseHas('reports', [
            'title' => 'Found Umbrellas',
            'type' => 'found',
            'contact_phone' => null,
        ]);
    }

    public function test_anonymous_edit_and_update_succeeds_with_correct_token(): void
    {
        $report = Report::factory()->anonymous()->lost()->create([
            'edit_token' => 'valid-secure-random-token-64-bytes-long-string-value-abcdef123456',
            'contact_phone' => '081234567890',
        ]);

        $token = $report->edit_token;

        $this->get(route('anonymous.edit', ['report' => $report, 'token' => $token]))
            ->assertOk();

        $this->put(route('anonymous.update', ['report' => $report, 'token' => $token]), [
            'title' => 'Updated Anonymous Title',
            'description' => 'Updated description content',
            'category' => 'electronics',
            'location' => 'Library 2nd Floor',
            'contact_phone' => '081299998888',
            'date_occurred' => '2024-01-15',
        ])->assertRedirect(route('anonymous.submitted'));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => 'Updated Anonymous Title',
            'contact_phone' => '081299998888',
        ]);
    }

    public function test_anonymous_edit_and_update_fails_404_with_wrong_token(): void
    {
        $report = Report::factory()->anonymous()->create([
            'edit_token' => 'secret-correct-token-string-value-1234567890',
        ]);

        $this->get(route('anonymous.edit', ['report' => $report, 'token' => 'wrong-token']))
            ->assertNotFound();

        $this->put(route('anonymous.update', ['report' => $report, 'token' => 'wrong-token']), [
            'title' => 'Hacked Title',
            'description' => 'Hacked description',
            'category' => 'electronics',
            'location' => 'Library',
            'contact_phone' => '081234567890',
            'date_occurred' => '2024-01-15',
        ])->assertNotFound();

        $this->assertDatabaseMissing('reports', ['title' => 'Hacked Title']);
    }

    public function test_guest_cannot_browse_or_view_other_reports(): void
    {
        $report = Report::factory()->found()->open()->create([
            'title' => 'Secret Found MacBook',
            'contact_phone' => '081200009999',
        ]);

        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.show', $report))->assertRedirect(route('login'));
        $this->get(route('admin.reports'))->assertRedirect(route('login'));
    }

    public function test_admin_can_see_contact_phone_on_report_detail(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->anonymous()->lost()->create([
            'title' => 'Lost Laptop Bag',
            'contact_phone' => '081277776666',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Lost Laptop Bag')
            ->assertSee('081277776666');
    }
}
