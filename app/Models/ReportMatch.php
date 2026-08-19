<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportMatch extends Model
{
    use HasFactory;

    protected $table = 'report_matches';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'lost_report_id', 'found_report_id', 'score', 'explanation', 'status',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'explanation' => 'array',
        ];
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'lost_report_id');
    }

    public function foundReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'found_report_id');
    }

    /**
     * Get the "other" report relative to the given report.
     */
    public function otherReport(Report $report): Report
    {
        if ($report->id === $this->lost_report_id) {
            return $this->foundReport;
        }
        return $this->lostReport;
    }

    /**
     * Get a human-readable summary of the match explanation.
     */
    public function getExplanationSummary(): string
    {
        $explanation = $this->explanation ?? [];
        $parts = [];

        foreach ($explanation as $signal) {
            if (isset($signal['reason']) && ($signal['score'] ?? 0) > 0) {
                $parts[] = $signal['reason'];
            }
        }

        return !empty($parts)
            ? 'Match reasons: ' . implode(', ', $parts)
            : 'No detailed explanation available.';
    }
}
