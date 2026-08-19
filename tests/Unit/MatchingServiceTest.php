<?php

namespace Tests\Unit;

use App\Models\Report;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private MatchingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MatchingService();
    }

    public function test_same_category_scores_25_points(): void
    {
        $lost = Report::factory()->lost()->create(['category' => 'electronics', 'description' => 'A phone', 'location' => 'Place A', 'date_occurred' => '2024-01-15']);
        $found = Report::factory()->found()->create(['category' => 'electronics', 'description' => 'A device', 'location' => 'Place B', 'date_occurred' => '2024-03-15']);

        $result = $this->service->calculateScore($lost, $found);
        $categorySignal = collect($result['explanation'])->firstWhere('signal', 'category');

        $this->assertEquals(25, $categorySignal['score']);
    }

    public function test_different_category_scores_zero(): void
    {
        $lost = Report::factory()->lost()->create(['category' => 'electronics', 'description' => 'A phone', 'location' => 'Place A']);
        $found = Report::factory()->found()->create(['category' => 'clothing', 'description' => 'A jacket', 'location' => 'Place B']);

        $result = $this->service->calculateScore($lost, $found);
        $categorySignal = collect($result['explanation'])->firstWhere('signal', 'category');

        $this->assertEquals(0, $categorySignal['score']);
    }

    public function test_same_location_scores_20_points(): void
    {
        $lost = Report::factory()->lost()->create(['location' => 'Library Building', 'description' => 'item A', 'category' => 'other']);
        $found = Report::factory()->found()->create(['location' => 'Library Building', 'description' => 'item B', 'category' => 'other']);

        $result = $this->service->calculateScore($lost, $found);
        $locationSignal = collect($result['explanation'])->firstWhere('signal', 'location');

        $this->assertEquals(20, $locationSignal['score']);
    }

    public function test_different_location_scores_zero(): void
    {
        $lost = Report::factory()->lost()->create(['location' => 'Library Building', 'description' => 'item A', 'category' => 'other']);
        $found = Report::factory()->found()->create(['location' => 'Gymnasium', 'description' => 'item B', 'category' => 'other']);

        $result = $this->service->calculateScore($lost, $found);
        $locationSignal = collect($result['explanation'])->firstWhere('signal', 'location');

        $this->assertEquals(0, $locationSignal['score']);
    }

    public function test_close_dates_score_high(): void
    {
        $lost = Report::factory()->lost()->create(['date_occurred' => '2024-01-15', 'description' => 'item', 'category' => 'other', 'location' => 'A']);
        $found = Report::factory()->found()->create(['date_occurred' => '2024-01-16', 'description' => 'item', 'category' => 'other', 'location' => 'A']);

        $result = $this->service->calculateScore($lost, $found);
        $dateSignal = collect($result['explanation'])->firstWhere('signal', 'date_proximity');

        $this->assertEquals(15, $dateSignal['score']); // 1 day diff = max
    }

    public function test_far_dates_score_zero(): void
    {
        $lost = Report::factory()->lost()->create(['date_occurred' => '2024-01-15', 'description' => 'item', 'category' => 'other', 'location' => 'A']);
        $found = Report::factory()->found()->create(['date_occurred' => '2024-06-15', 'description' => 'item', 'category' => 'other', 'location' => 'A']);

        $result = $this->service->calculateScore($lost, $found);
        $dateSignal = collect($result['explanation'])->firstWhere('signal', 'date_proximity');

        $this->assertEquals(0, $dateSignal['score']);
    }

    public function test_high_text_similarity_scores_well(): void
    {
        $lost = Report::factory()->lost()->create([
            'title' => 'Black Samsung Galaxy S24',
            'description' => 'Lost my black Samsung Galaxy S24 Ultra phone with cracked screen',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-15',
        ]);
        $found = Report::factory()->found()->create([
            'title' => 'Samsung Galaxy Phone',
            'description' => 'Found a black Samsung Galaxy phone with cracked screen near library',
            'category' => 'electronics',
            'location' => 'Library',
            'date_occurred' => '2024-01-16',
        ]);

        $result = $this->service->calculateScore($lost, $found);
        $textSignal = collect($result['explanation'])->firstWhere('signal', 'text_similarity');

        $this->assertGreaterThan(10, $textSignal['score']);
    }

    public function test_perfect_match_scores_very_high(): void
    {
        $lost = Report::factory()->lost()->create([
            'title' => 'Black Samsung Galaxy S24',
            'description' => 'Lost my black Samsung Galaxy S24 Ultra phone with cracked screen protector',
            'category' => 'electronics',
            'location' => 'Library Building',
            'date_occurred' => '2024-01-15',
        ]);
        $found = Report::factory()->found()->create([
            'title' => 'Black Samsung Galaxy S24',
            'description' => 'Found a black Samsung Galaxy S24 Ultra phone with cracked screen protector',
            'category' => 'electronics',
            'location' => 'Library Building',
            'date_occurred' => '2024-01-15',
        ]);

        $result = $this->service->calculateScore($lost, $found);

        $this->assertGreaterThan(75, $result['score']);
    }

    public function test_conflicting_signals_produce_moderate_score(): void
    {
        // Same category but very different location and date
        $lost = Report::factory()->lost()->create([
            'title' => 'A phone',
            'description' => 'A phone device',
            'category' => 'electronics',
            'location' => 'North Campus Library',
            'date_occurred' => '2024-01-15',
        ]);
        $found = Report::factory()->found()->create([
            'title' => 'Some phone',
            'description' => 'Some phone device',
            'category' => 'electronics',
            'location' => 'South Campus Gymnasium',
            'date_occurred' => '2024-03-15',
        ]);

        $result = $this->service->calculateScore($lost, $found);

        // Should not score very high despite same category
        $this->assertLessThan(75, $result['score']);
        $this->assertGreaterThan(20, $result['score']); // But should have some score from category + text
    }

    public function test_missing_location_does_not_crash(): void
    {
        $lost = Report::factory()->lost()->create(['location' => '', 'description' => 'item', 'category' => 'other']);
        $found = Report::factory()->found()->create(['location' => 'Library', 'description' => 'item', 'category' => 'other']);

        $result = $this->service->calculateScore($lost, $found);
        $locationSignal = collect($result['explanation'])->firstWhere('signal', 'location');

        $this->assertEquals(0, $locationSignal['score']);
    }

    public function test_explanation_contains_all_signals(): void
    {
        $lost = Report::factory()->lost()->create(['description' => 'item', 'category' => 'other', 'location' => 'A']);
        $found = Report::factory()->found()->create(['description' => 'item', 'category' => 'other', 'location' => 'B']);

        $result = $this->service->calculateScore($lost, $found);
        $signals = collect($result['explanation'])->pluck('signal')->all();

        $this->assertContains('category', $signals);
        $this->assertContains('text_similarity', $signals);
        $this->assertContains('location', $signals);
        $this->assertContains('date_proximity', $signals);
        $this->assertContains('keyword_overlap', $signals);
    }

    public function test_score_is_deterministic(): void
    {
        $lost = Report::factory()->lost()->create(['description' => 'black wallet leather', 'category' => 'accessories', 'location' => 'Cafeteria']);
        $found = Report::factory()->found()->create(['description' => 'leather wallet black', 'category' => 'accessories', 'location' => 'Cafeteria']);

        $result1 = $this->service->calculateScore($lost, $found);
        $result2 = $this->service->calculateScore($lost, $found);

        $this->assertEquals($result1['score'], $result2['score']);
    }

    public function test_candidate_filtering_returns_opposite_type(): void
    {
        $lost = Report::factory()->lost()->create(['category' => 'electronics']);
        Report::factory()->lost()->count(3)->create(['category' => 'electronics']); // Same type
        Report::factory()->found()->count(2)->create(['category' => 'electronics']); // Opposite type

        $candidates = $this->service->findCandidates($lost);

        foreach ($candidates as $candidate) {
            $this->assertEquals(Report::TYPE_FOUND, $candidate->type);
        }
    }

    public function test_candidate_filtering_excludes_closed_reports(): void
    {
        $lost = Report::factory()->lost()->create(['category' => 'electronics']);
        Report::factory()->found()->closed()->create(['category' => 'electronics', 'title' => 'Closed One']);

        $candidates = $this->service->findCandidates($lost);

        $this->assertEmpty($candidates->where('status', Report::STATUS_CLOSED));
    }

    /**
     * Incident B regression: location mismatch should not produce high score.
     */
    public function test_location_mismatch_prevents_high_score(): void
    {
        $lost = Report::factory()->lost()->create([
            'category' => 'electronics',
            'title' => 'Phone',
            'description' => 'A phone',
            'location' => 'North Campus Library Building A Wing 3',
            'date_occurred' => '2024-01-15',
        ]);
        $found = Report::factory()->found()->create([
            'category' => 'electronics',
            'title' => 'Phone',
            'description' => 'A phone',
            'location' => 'South Campus Recreation Center Building Z',
            'date_occurred' => '2024-01-15',
        ]);

        $result = $this->service->calculateScore($lost, $found);

        // Category match = 25, text match might be moderate, but location = 0
        // Should NOT score 87+ as described in incident B
        $locationSignal = collect($result['explanation'])->firstWhere('signal', 'location');
        $this->assertEquals(0, $locationSignal['score']);

        // Total should be capped due to location mismatch
        $this->assertLessThan(87, $result['score']);
    }
}
