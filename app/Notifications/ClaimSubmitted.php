<?php

namespace App\Notifications;

use App\Models\Claim;
use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClaimSubmitted extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Claim $claim,
    ) {}

    public function dedupKey(): string
    {
        return "claim-submitted-{$this->claim->id}";
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $report = $this->claim->report;
        $claimant = $this->claim->user;

        return [
            'type' => 'claim_submitted',
            'claim_id' => $this->claim->id,
            'report_id' => $report->id,
            'claimant_name' => $claimant->name,
            'message' => "{$claimant->name} has submitted a claim on your found item: \"{$report->title}\"",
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
