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

        $user = User::factory()->create();
        $lost = Report::factory()->lost()->create(['user_id' => $user->id]);
        $found = Report::factory()->found()->create();

        $match = ReportMatch::factory()->create([
            'lost_report_id' => $lost->id,
            'found_report_id' => $found->id,
            'score' => 80,
        ]);

        $user->notify(new NewMatchFound($match, $lost));

        Notification::assertSentTo($user, NewMatchFound::class);
    }

    public function test_notification_deduplication_via_should_send(): void
    {
        $user = User::factory()->create();
        $lost = Report::factory()->lost()->create(['user_id' => $user->id]);
        $found = Report::factory()->found()->create();

        $match = ReportMatch::factory()->create([
            'lost_report_id' => $lost->id,
            'found_report_id' => $found->id,
            'score' => 80,
        ]);

        $notification = new NewMatchFound($match, $lost);

        // First send should succeed (shouldSend returns true)
        $this->assertTrue($notification->shouldSend($user, 'database'));

        // Manually create the notification to simulate first send
        $user->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => NewMatchFound::class,
            'data' => $notification->toArray($user),
            'dedup_key' => $notification->dedupKey(),
        ]);

        // Second send should be blocked (shouldSend returns false)
        $this->assertFalse($notification->shouldSend($user, 'database'));
    }

    public function test_user_can_view_notifications(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('notifications.index'))->assertOk();
    }

    public function test_user_can_mark_notification_as_read(): void
    {
        $user = User::factory()->create();

        $notification = $user->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => 'test',
            'data' => ['message' => 'Test notification'],
        ]);

        $this->actingAs($user)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_read_others_notification(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $notification = $user1->notifications()->create([
            'id' => \Illuminate\Support\Str::uuid(),
            'type' => 'test',
            'data' => ['message' => 'Private'],
        ]);

        $this->actingAs($user2)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();
    }
}
