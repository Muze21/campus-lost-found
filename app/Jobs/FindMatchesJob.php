<?php

namespace App\Jobs;

use App\Models\Report;
use App\Models\ReportMatch;
use App\Notifications\NewMatchFound;
use App\Services\MatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FindMatchesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     */
    public array $backoff = [10, 30, 60];

    /**
     * Unique job key to prevent duplicate execution.
     */
    public function uniqueId(): string
    {
        return 'find-matches-' . $this->reportId;
    }

    /**
     * The number of seconds the unique lock should be maintained.
     */
    public int $uniqueFor = 300;

    public function __construct(
        private readonly int $reportId
    ) {}

    public function handle(MatchingService $matchingService): void
    {
        $report = Report::find($this->reportId);

        if (!$report) {
            Log::warning('FindMatchesJob: Report not found', ['report_id' => $this->reportId]);
            return;
        }

        // Only process open reports
        if (!$report->isOpen()) {
            Log::info('FindMatchesJob: Report is not open, skipping', [
                'report_id' => $this->reportId,
                'status' => $report->status,
            ]);
            return;
        }

        // Don't process expired reports
        if ($report->isExpired()) {
            Log::info('FindMatchesJob: Report is expired, skipping', ['report_id' => $this->reportId]);
            return;
        }

        try {
            $matches = $matchingService->findMatches($report);

            Log::info('FindMatchesJob: Matching complete', [
                'report_id' => $this->reportId,
                'matches_found' => count($matches),
            ]);

            // Notify report owner about high-confidence matches
            $this->notifyHighConfidenceMatches($report, $matches);

        } catch (\Throwable $e) {
            Log::error('FindMatchesJob: Error during matching', [
                'report_id' => $this->reportId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Notify users about high-confidence matches.
     * Uses dedup_key to prevent duplicate notifications on retry.
     */
    private function notifyHighConfidenceMatches(Report $report, array $matches): void
    {
        foreach ($matches as $match) {
            if ($match->score < MatchingService::MIN_SCORE_TO_NOTIFY) {
                continue;
            }

            // Only notify for newly created matches (idempotency check)
            if (!$match->wasRecentlyCreated) {
                continue;
            }

            // Notify the report owner
            if ($report->user) {
                $report->user->notify(new NewMatchFound($match, $report));
            }

            // Also notify the other report's owner
            $otherReport = $match->otherReport($report);
            if ($otherReport->user && $otherReport->user_id !== $report->user_id) {
                $otherReport->user->notify(new NewMatchFound($match, $otherReport));
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('FindMatchesJob: Job failed permanently', [
            'report_id' => $this->reportId,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
