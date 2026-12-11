<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportMatch;
use App\Models\User;
use App\Notifications\NewMatchFound;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_match_notification_is_created(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['is_admin' => true]);
        $lost = Report::factory()->lost()->create(['user_id' => $admin->id]);
        $found = Report::factory()->found()->create();

        $match = ReportMatch::factory()->create([
            'lost_report_id' => $lost->id,
            'found_report_id' => $found->id,
            'score' => 80,
        ]);

        $admin->notify(new NewMatchFound($match, $lost));

        Notification::assertSentTo($admin, NewMatchFound::class);
    }

    public function test_notification_deduplication_via_should_send(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $lost = Report::factory()->lost()->create(['user_id' => $admin->id]);
        $found = Report::factory()->found()->create();

        $match = ReportMatch::factory()->create([
            'lost_report_id' => $lost->id,
            'found_report_id' => $found->id,
            'score' => 80,
        ]);

        $notification = new NewMatchFound($match, $lost);

        $this->assertTrue($notification->shouldSend($admin, 'database'));

        $admin->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => NewMatchFound::class,
            'data' => $notification->toArray($admin),
            'dedup_key' => $notification->dedupKey(),
        ]);

        $this->assertFalse($notification->shouldSend($admin, 'database'));
    }

    public function test_admin_can_view_notifications(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('notifications.index'))->assertOk();
    }

    public function test_admin_can_mark_notification_as_read(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $notification = $admin->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => 'test',
            'data' => ['message' => 'Test notification'],
        ]);

        $this->actingAs($admin)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_admin_cannot_read_others_notification(): void
    {
        $admin1 = User::factory()->create(['is_admin' => true]);
        $admin2 = User::factory()->create(['is_admin' => true]);

        $notification = $admin1->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => 'test',
            'data' => ['message' => 'Private'],
        ]);

        $this->actingAs($admin2)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();
    }
}
