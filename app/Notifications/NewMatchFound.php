<?php

namespace App\Notifications;

use App\Models\Report;
use App\Models\ReportMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewMatchFound extends Notification
{
    use Queueable;

    public function __construct(
        private readonly ReportMatch $match,
        private readonly Report $forReport,
    ) {}

    /**
     * Determine a unique deduplication key for this notification.
     */
    public function dedupKey(): string
    {
        return "match-found-{$this->match->id}-user-{$this->forReport->user_id}";
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $otherReport = $this->match->otherReport($this->forReport);

        return [
            'type' => 'match_found',
            'match_id' => $this->match->id,
            'report_id' => $this->forReport->id,
            'other_report_id' => $otherReport->id,
            'score' => $this->match->score,
            'message' => "A potential match (score: {$this->match->score}/100) was found for your {$this->forReport->type} report: \"{$this->forReport->title}\"",
            'dedup_key' => $this->dedupKey(),
        ];
    }

    /**
     * Determine if the notification should be sent.
     * Prevents duplicate notifications by checking dedup_key.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return !$notifiable->notifications()
            ->where('dedup_key', $this->dedupKey())
            ->exists();
    }
}
