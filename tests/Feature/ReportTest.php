<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    // === Authorization ===

    public function test_guest_can_browse_reports(): void
    {
        Report::factory()->count(3)->create();
        $this->get(route('reports.index'))->assertOk();
    }

    public function test_guest_can_view_report(): void
    {
        $report = Report::factory()->create();
        $this->get(route('reports.show', $report))->assertOk();
    }

    public function test_guest_cannot_create_report(): void
    {
        $this->get(route('reports.create'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_report(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'lost',
            'title' => 'My Lost Phone',
            'description' => 'A black Samsung Galaxy S24',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', [
            'user_id' => $user->id,
            'title' => 'My Lost Phone',
            'type' => 'lost',
        ]);
    }

    public function test_owner_can_update_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->put(route('reports.update', $report), [
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'category' => $report->category,
            'location' => $report->location,
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertDatabaseHas('reports', ['id' => $report->id, 'title' => 'Updated Title']);
    }

    public function test_non_owner_cannot_update_report(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)->put(route('reports.update', $report), [
            'title' => 'Hacked Title',
            'description' => 'Hacked',
            'category' => $report->category,
            'location' => $report->location,
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
        ])->assertForbidden();
    }

    public function test_non_owner_cannot_delete_report(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $report = Report::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($other)
            ->delete(route('reports.destroy', $report))
            ->assertForbidden();
    }

    public function test_admin_can_update_any_report(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->create();

        $this->actingAs($admin)->put(route('reports.update', $report), [
            'title' => 'Admin Updated',
            'description' => 'Updated by admin',
            'category' => $report->category,
            'location' => $report->location,
            'date_occurred' => $report->date_occurred->format('Y-m-d'),
        ])->assertRedirect();
    }

    // === Validation ===

    public function test_report_creation_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [])
            ->assertSessionHasErrors(['type', 'title', 'description', 'category', 'location', 'date_occurred']);
    }

    public function test_report_rejects_invalid_type(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'stolen',
            'title' => 'Test',
            'description' => 'Test',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ])->assertSessionHasErrors('type');
    }

    public function test_report_rejects_future_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'lost',
            'title' => 'Test',
            'description' => 'Test',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2099-01-01',
        ])->assertSessionHasErrors('date_occurred');
    }

    // === Image Upload ===

    public function test_report_accepts_valid_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'found',
            'title' => 'Found item',
            'description' => 'Description of found item',
            'category' => 'electronics',
            'location' => 'Cafeteria',
            'date_occurred' => '2024-01-15',
            'image' => UploadedFile::fake()->image('photo.jpg', 640, 480),
        ])->assertRedirect();

        $report = Report::first();
        $this->assertNotNull($report->image_path);
    }

    public function test_report_rejects_non_image_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'found',
            'title' => 'Found item',
            'description' => 'Description',
            'category' => 'electronics',
            'location' => 'Cafeteria',
            'date_occurred' => '2024-01-15',
            'image' => UploadedFile::fake()->create('malware.exe', 1024),
        ])->assertSessionHasErrors('image');
    }

    public function test_report_rejects_oversized_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('reports.store'), [
            'type' => 'found',
            'title' => 'Found item',
            'description' => 'Description',
            'category' => 'electronics',
            'location' => 'Cafeteria',
            'date_occurred' => '2024-01-15',
            'image' => UploadedFile::fake()->image('huge.jpg')->size(10240), // 10MB
        ])->assertSessionHasErrors('image');
    }

    // === Lifecycle / State Transitions ===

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
