<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_prevents_duplicate_claim_records(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->found()->open()->create();

        Claim::create([
            'report_id' => $report->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'description' => 'First claim',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Claim::create([
            'report_id' => $report->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'description' => 'Duplicate claim',
        ]);
    }

    public function test_admin_can_resolve_dispute_and_approve_claim(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->found()->open()->create();
        $claim1 = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);
        $claim2 = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.reports.resolve', $report), [
            'resolution' => 'approve_claim',
            'claim_id' => $claim1->id,
            'reason' => 'Verified ID at front desk',
        ])->assertRedirect();

        $this->assertEquals('approved', $claim1->fresh()->status);
        $this->assertEquals('rejected', $claim2->fresh()->status);
        $this->assertEquals(Report::STATUS_CLAIMED, $report->fresh()->status);
    }

    public function test_admin_can_reject_all_pending_claims(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $report = Report::factory()->found()->open()->create();
        $claim = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.reports.resolve', $report), [
            'resolution' => 'reject_all',
            'reason' => 'Insufficient proof',
        ])->assertRedirect();

        $this->assertEquals('rejected', $claim->fresh()->status);
    }
}
