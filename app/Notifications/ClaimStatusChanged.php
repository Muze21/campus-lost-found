<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClaimStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Claim $claim,
        private readonly string $oldStatus,
    ) {}

    public function dedupKey(): string
    {
        return "claim-status-{$this->claim->id}-{$this->claim->status}-{$this->claim->updated_at->timestamp}";
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $report = $this->claim->report;
        $statusMessages = [
            'approved' => "Your claim on \"{$report->title}\" has been approved!",
            'rejected' => "Your claim on \"{$report->title}\" has been rejected.",
            'cancelled' => "A claim on \"{$report->title}\" has been cancelled.",
        ];

        return [
            'type' => 'claim_status_changed',
            'claim_id' => $this->claim->id,
            'report_id' => $report->id,
            'old_status' => $this->oldStatus,
            'new_status' => $this->claim->status,
            'message' => $statusMessages[$this->claim->status] ?? "Claim status changed to {$this->claim->status}",
            'dedup_key' => $this->dedupKey(),
        ];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return !$notifiable->notifications()
            ->where('dedup_key', $this->dedupKey())
            ->exists();
    }
}
