<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportMatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Matching Engine Service
 *
 * Scoring Algorithm:
 * ─────────────────
 * Total score: 0-100 points across 5 signals:
 *
 * 1. Category Match (25 pts): Exact category match = 25, otherwise 0.
 *    Rationale: Category is the strongest discrete filter. Items of different
 *    categories rarely match.
 *
 * 2. Text Similarity (30 pts): Word-overlap coefficient between title+description.
 *    Uses Jaccard-like similarity on normalized word sets.
 *    Rationale: Description is the richest signal but also the noisiest.
 *
 * 3. Location Similarity (20 pts): Exact match = 20, partial string match = 10, else 0.
 *    If lat/lng available, uses haversine distance: <500m = 20, <2km = 12, <5km = 5.
 *    Rationale: Proximity is a strong signal but locations may be described differently.
 *
 * 4. Date Proximity (15 pts): Based on days between occurrences.
 *    0-2 days = 15, 3-7 days = 12, 8-14 days = 8, 15-30 days = 4, >30 days = 0.
 *    Rationale: Items found within days of being lost are most likely matches.
 *    Found date should be >= lost date (penalty if found before lost).
 *
 * 5. Keyword Overlap (10 pts): Extracted significant words (>3 chars, not stopwords)
 *    from descriptions, scored by overlap proportion.
 *    Rationale: Catches specific identifying terms like brand names, colors, etc.
 *
 * Candidate Filtering:
 * ────────────────────
 * To avoid O(N²) comparisons, candidates are pre-filtered:
 * - Must be opposite type (lost↔found)
 * - Must be 'open' status
 * - Same category OR overlapping significant words in title
 * - Date within ±60 days
 * - Not expired
 *
 * This reduces the candidate set dramatically before scoring.
 *
 * Edge Cases:
 * ──────────
 * - Missing location: location score = 0, no penalty to other signals
 * - Missing date: uses created_at as fallback
 * - Same category but different location: category score + 0 location = 25/100
 *   which is below the notification threshold (50), preventing false positives
 * - Conflicting descriptions: text similarity will naturally be low
 */
class MatchingService
{
    // Minimum score to persist a match
    public const MIN_SCORE_TO_PERSIST = 20;

    // Minimum score to notify the user
    public const MIN_SCORE_TO_NOTIFY = 50;

    // Maximum candidates to score per report (performance bound)
    public const MAX_CANDIDATES = 200;

    // Common English & Indonesian stopwords to exclude from keyword extraction
    private const STOPWORDS = [
        // English
        'the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for',
        'of', 'with', 'by', 'from', 'is', 'was', 'are', 'were', 'be', 'been',
        'being', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would',
        'could', 'should', 'may', 'might', 'shall', 'can', 'need', 'dare',
        'it', 'its', 'this', 'that', 'these', 'those', 'i', 'me', 'my',
        'we', 'our', 'you', 'your', 'he', 'she', 'him', 'her', 'they',
        'them', 'their', 'what', 'which', 'who', 'when', 'where', 'how',
        'not', 'no', 'nor', 'as', 'if', 'then', 'than', 'too', 'very',
        'just', 'about', 'above', 'after', 'again', 'all', 'also', 'any',
        'because', 'before', 'between', 'both', 'each', 'few', 'more',
        'most', 'other', 'some', 'such', 'into', 'over', 'own', 'same',
        'so', 'only', 'here', 'there', 'out', 'up', 'down', 'off', 'once',
        'lost', 'found', 'item', 'please', 'help', 'think', 'left', 'near',
        // Indonesian
        'yang', 'dan', 'atau', 'tapi', 'tetapi', 'dari', 'untuk', 'dengan',
        'pada', 'dalam', 'adalah', 'akan', 'sudah', 'belum', 'tidak', 'bukan',
        'bisa', 'dapat', 'harus', 'sangat', 'juga', 'hanya', 'saja', 'lagi',
        'saya', 'aku', 'kami', 'kita', 'kamu', 'anda', 'mereka', 'milik', 'punya',
        'hilang', 'ditemukan', 'ketemu', 'barang', 'tolong', 'bantu', 'minta',
        'dekat', 'sekitar', 'area', 'sebelah', 'depan', 'belakang', 'lantai',
        'kemarin', 'tadi', 'pagi', 'siang', 'sore', 'malam', 'hari', 'warna',
        'tertinggal', 'jatuh', 'ketinggalan', 'mohon', 'hubungi', 'jika', 'kalau',
    ];

    /**
     * Find and score matches for a given report.
     *
     * @return array<ReportMatch> Created/updated matches
     */
    public function findMatches(Report $report): array
    {
        $candidates = $this->findCandidates($report);
        $matches = [];

        foreach ($candidates as $candidate) {
            $result = $this->calculateScore($report, $candidate);

            if ($result['score'] >= self::MIN_SCORE_TO_PERSIST) {
                [$lostId, $foundId] = $report->type === Report::TYPE_LOST
                    ? [$report->id, $candidate->id]
                    : [$candidate->id, $report->id];

                $match = ReportMatch::updateOrCreate(
                    [
                        'lost_report_id' => $lostId,
                        'found_report_id' => $foundId,
                    ],
                    [
                        'score' => $result['score'],
                        'explanation' => $result['explanation'],
                        // Don't override status if match already exists (idempotency)
                    ]
                );

                // Only set status to pending for new matches
                if ($match->wasRecentlyCreated) {
                    $match->status = ReportMatch::STATUS_PENDING;
                    $match->save();
                }

                $matches[] = $match;
            }
        }

        return $matches;
    }

    /**
     * Find candidate reports for matching.
     * Uses indexed queries to avoid full table scan.
     */
    public function findCandidates(Report $report): \Illuminate\Database\Eloquent\Collection
    {
        $oppositeType = $report->type === Report::TYPE_LOST
            ? Report::TYPE_FOUND
            : Report::TYPE_LOST;

        $dateFrom = ($report->date_occurred ?? $report->created_at)->copy()->subDays(60);
        $dateTo = ($report->date_occurred ?? $report->created_at)->copy()->addDays(60);

        // Extract significant words from the report's title for broader matching
        $significantWords = $this->extractKeywords($report->title . ' ' . $report->description);
        $titleWords = $this->extractKeywords($report->title);

        $query = Report::query()
            ->where('type', $oppositeType)
            ->where('status', Report::STATUS_OPEN)
            ->notExpired()
            ->where('id', '!=', $report->id)
            ->whereBetween('date_occurred', [$dateFrom, $dateTo]);

        // Pre-filter: same category OR title word overlap
        $query->where(function ($q) use ($report, $titleWords) {
            $q->where('category', $report->category);
            foreach (array_slice($titleWords, 0, 5) as $word) {
                if (strlen($word) >= 4) {
                    $q->orWhere('title', 'like', '%' . $word . '%');
                }
            }
        });

        return $query->limit(self::MAX_CANDIDATES)->get();
    }

    /**
     * Calculate match score between two reports.
     *
     * @return array{score: int, explanation: array}
     */
    public function calculateScore(Report $reportA, Report $reportB): array
    {
        // Ensure we're comparing lost↔found
        [$lost, $found] = $reportA->type === Report::TYPE_LOST
            ? [$reportA, $reportB]
            : [$reportB, $reportA];

        $explanation = [];

        // Signal 1: Category Match (25 points)
        $categoryScore = $this->scoreCategoryMatch($lost, $found);
        $explanation[] = $categoryScore;

        // Signal 2: Text Similarity (30 points)
        $textScore = $this->scoreTextSimilarity($lost, $found);
        $explanation[] = $textScore;

        // Signal 3: Location Similarity (20 points)
        $locationScore = $this->scoreLocationSimilarity($lost, $found);
        $explanation[] = $locationScore;

        // Signal 4: Date Proximity (15 points)
        $dateScore = $this->scoreDateProximity($lost, $found);
        $explanation[] = $dateScore;

        // Signal 5: Keyword Overlap (10 points)
        $keywordScore = $this->scoreKeywordOverlap($lost, $found);
        $explanation[] = $keywordScore;

        $totalScore = min(100, array_sum(array_column($explanation, 'score')));

        return [
            'score' => $totalScore,
            'explanation' => $explanation,
        ];
    }

    private function scoreCategoryMatch(Report $lost, Report $found): array
    {
        $maxPoints = 25;
        $match = strtolower($lost->category) === strtolower($found->category);

        return [
            'signal' => 'category',
            'score' => $match ? $maxPoints : 0,
            'max' => $maxPoints,
            'reason' => $match
                ? "Same category: {$lost->category}"
                : "Different categories: {$lost->category} vs {$found->category}",
        ];
    }

    private function scoreTextSimilarity(Report $lost, Report $found): array
    {
        $maxPoints = 30;

        $textA = strtolower($lost->title . ' ' . $lost->description);
        $textB = strtolower($found->title . ' ' . $found->description);

        $wordsA = array_unique(array_filter(preg_split('/\W+/', $textA), fn($w) => strlen($w) > 2));
        $wordsB = array_unique(array_filter(preg_split('/\W+/', $textB), fn($w) => strlen($w) > 2));

        if (empty($wordsA) || empty($wordsB)) {
            return [
                'signal' => 'text_similarity',
                'score' => 0,
                'max' => $maxPoints,
                'reason' => 'Insufficient text for comparison',
            ];
        }

        $intersection = array_intersect($wordsA, $wordsB);
        $union = array_unique(array_merge($wordsA, $wordsB));

        // Jaccard similarity
        $similarity = count($intersection) / count($union);
        $score = (int) round($similarity * $maxPoints);

        $overlapCount = count($intersection);
        $reason = $score > 0
            ? "Text similarity: {$overlapCount} shared words ({$score}/{$maxPoints})"
            : 'No significant text overlap';

        return [
            'signal' => 'text_similarity',
            'score' => $score,
            'max' => $maxPoints,
            'reason' => $reason,
        ];
    }

    private function scoreLocationSimilarity(Report $lost, Report $found): array
    {
        $maxPoints = 20;

        // If both have coordinates, use haversine distance
        if ($lost->latitude && $lost->longitude && $found->latitude && $found->longitude) {
            $distance = $this->haversineDistance(
                (float) $lost->latitude, (float) $lost->longitude,
                (float) $found->latitude, (float) $found->longitude
            );

            $score = match (true) {
                $distance < 0.5 => $maxPoints,      // < 500m
                $distance < 2.0 => 12,               // < 2km
                $distance < 5.0 => 5,                // < 5km
                default => 0,
            };

            return [
                'signal' => 'location',
                'score' => $score,
                'max' => $maxPoints,
                'reason' => $score > 0
                    ? sprintf('Location proximity: %.1f km apart', $distance)
                    : sprintf('Locations too far apart: %.1f km', $distance),
            ];
        }

        // Fallback to string comparison
        $locA = strtolower(trim($lost->location ?? ''));
        $locB = strtolower(trim($found->location ?? ''));

        if (empty($locA) || empty($locB)) {
            return [
                'signal' => 'location',
                'score' => 0,
                'max' => $maxPoints,
                'reason' => 'Location data missing for one or both reports',
            ];
        }

        if ($locA === $locB) {
            return [
                'signal' => 'location',
                'score' => $maxPoints,
                'max' => $maxPoints,
                'reason' => "Exact same location: {$lost->location}",
            ];
        }

        // Partial match using Levenshtein or containment
        if (str_contains($locA, $locB) || str_contains($locB, $locA)) {
            return [
                'signal' => 'location',
                'score' => 14,
                'max' => $maxPoints,
                'reason' => "Partial location match: '{$lost->location}' / '{$found->location}'",
            ];
        }

        // Levenshtein similarity for similar location names
        $maxLen = max(strlen($locA), strlen($locB));
        if ($maxLen > 0 && $maxLen <= 255) {
            $distance = levenshtein($locA, $locB);
            $similarity = 1 - ($distance / $maxLen);
            if ($similarity > 0.6) {
                $score = (int) round($similarity * 10);
                return [
                    'signal' => 'location',
                    'score' => $score,
                    'max' => $maxPoints,
                    'reason' => "Similar location names ({$score}/{$maxPoints})",
                ];
            }
        }

        return [
            'signal' => 'location',
            'score' => 0,
            'max' => $maxPoints,
            'reason' => "Different locations: '{$lost->location}' vs '{$found->location}'",
        ];
    }

    private function scoreDateProximity(Report $lost, Report $found): array
    {
        $maxPoints = 15;

        $lostDate = $lost->date_occurred ?? $lost->created_at;
        $foundDate = $found->date_occurred ?? $found->created_at;

        if (!$lostDate || !$foundDate) {
            return [
                'signal' => 'date_proximity',
                'score' => 0,
                'max' => $maxPoints,
                'reason' => 'Date information missing',
            ];
        }

        $daysDiff = abs($lostDate->diffInDays($foundDate));

        // Penalty if found date is significantly before lost date (unlikely match)
        $foundBeforeLost = $foundDate->lt($lostDate);
        if ($foundBeforeLost && $daysDiff > 3) {
            return [
                'signal' => 'date_proximity',
                'score' => 0,
                'max' => $maxPoints,
                'reason' => "Found date ({$foundDate->format('Y-m-d')}) is {$daysDiff} days before lost date ({$lostDate->format('Y-m-d')})",
            ];
        }

        $score = match (true) {
            $daysDiff <= 2 => $maxPoints,
            $daysDiff <= 7 => 12,
            $daysDiff <= 14 => 8,
            $daysDiff <= 30 => 4,
            default => 0,
        };

        return [
            'signal' => 'date_proximity',
            'score' => $score,
            'max' => $maxPoints,
            'reason' => $score > 0
                ? "{$daysDiff}-day difference between reports"
                : "Date difference too large: {$daysDiff} days",
        ];
    }

    private function scoreKeywordOverlap(Report $lost, Report $found): array
    {
        $maxPoints = 10;

        $keywordsA = $this->extractKeywords($lost->description);
        $keywordsB = $this->extractKeywords($found->description);

        if (empty($keywordsA) || empty($keywordsB)) {
            return [
                'signal' => 'keyword_overlap',
                'score' => 0,
                'max' => $maxPoints,
                'reason' => 'Not enough keywords to compare',
            ];
        }

        $intersection = array_intersect($keywordsA, $keywordsB);
        $minCount = min(count($keywordsA), count($keywordsB));

        $overlap = count($intersection) / $minCount;
        $score = (int) round($overlap * $maxPoints);

        $sharedWords = implode(', ', array_slice($intersection, 0, 5));

        return [
            'signal' => 'keyword_overlap',
            'score' => $score,
            'max' => $maxPoints,
            'reason' => $score > 0
                ? "Shared keywords: {$sharedWords} ({$score}/{$maxPoints})"
                : 'No significant keyword overlap',
        ];
    }

    /**
     * Extract significant keywords from text.
     *
     * @return string[]
     */
    private function extractKeywords(string $text): array
    {
        $words = preg_split('/\W+/', strtolower($text));
        return array_values(array_unique(array_filter(
            $words,
            fn($word) => strlen($word) > 3 && !in_array($word, self::STOPWORDS, true)
        )));
    }

    /**
     * Calculate haversine distance between two points in kilometers.
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
