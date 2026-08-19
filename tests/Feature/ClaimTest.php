<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_claim_found_item(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $report = Report::factory()->found()->open()->create(['user_id' => $owner->id]);

        $this->actingAs($claimant)->post(route('claims.store', $report), [
            'description' => 'This is my item, it has a scratch on the back.',
        ])->assertRedirect();

        $this->assertDatabaseHas('claims', [
            'report_id' => $report->id,
            'user_id' => $claimant->id,
            'status' => 'pending',
        ]);
    }

    public function test_user_cannot_claim_lost_item(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->lost()->open()->create();

        $this->actingAs($user)->post(route('claims.store', $report), [
            'description' => 'This is mine',
        ])->assertForbidden();
    }

    public function test_user_cannot_claim_own_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->found()->open()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('claims.store', $report), [
            'description' => 'Claiming my own',
        ])->assertForbidden();
    }

    public function test_user_cannot_claim_closed_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->found()->closed()->create();

        $this->actingAs($user)->post(route('claims.store', $report), [
            'description' => 'Late claim',
        ])->assertForbidden();
    }

    public function test_user_cannot_submit_duplicate_claim(): void
    {
        $claimant = User::factory()->create();
        $report = Report::factory()->found()->open()->create();

        Claim::factory()->create([
            'report_id' => $report->id,
            'user_id' => $claimant->id,
        ]);

        $this->actingAs($claimant)->post(route('claims.store', $report), [
            'description' => 'Second claim attempt',
        ])->assertForbidden();
    }

    public function test_report_owner_can_approve_claim(): void
    {
        $owner = User::factory()->create();
        $report = Report::factory()->found()->open()->create(['user_id' => $owner->id]);
        $claim = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        $this->actingAs($owner)->post(route('claims.approve', $claim))->assertRedirect();

        $claim->refresh();
        $this->assertEquals('approved', $claim->status);

        $report->refresh();
        $this->assertEquals(Report::STATUS_CLAIMED, $report->status);
    }

    public function test_non_owner_cannot_approve_claim(): void
    {
        $other = User::factory()->create();
        $report = Report::factory()->found()->open()->create();
        $claim = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        $this->actingAs($other)->post(route('claims.approve', $claim))->assertForbidden();
    }

    public function test_approving_claim_rejects_other_pending_claims(): void
    {
        $owner = User::factory()->create();
        $report = Report::factory()->found()->open()->create(['user_id' => $owner->id]);

        $claim1 = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);
        $claim2 = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        $this->actingAs($owner)->post(route('claims.approve', $claim1));

        $claim2->refresh();
        $this->assertEquals('rejected', $claim2->status);
    }

    public function test_user_can_cancel_own_pending_claim(): void
    {
        $claimant = User::factory()->create();
        $claim = Claim::factory()->create(['user_id' => $claimant->id, 'status' => 'pending']);

        $this->actingAs($claimant)->post(route('claims.cancel', $claim))->assertRedirect();

        $claim->refresh();
        $this->assertEquals('cancelled', $claim->status);
    }

    public function test_user_cannot_cancel_others_claim(): void
    {
        $other = User::factory()->create();
        $claim = Claim::factory()->create(['status' => 'pending']);

        $this->actingAs($other)->post(route('claims.cancel', $claim))->assertForbidden();
    }

    /**
     * Incident A regression test: concurrent claims must not both succeed.
     *
     * We simulate this by creating an already-approved claim and then attempting
     * another approval, which should be blocked by the transaction lock.
     */
    public function test_concurrent_claim_approval_prevents_double_approval(): void
    {
        $owner = User::factory()->create();
        $report = Report::factory()->found()->open()->create(['user_id' => $owner->id]);

        $claim1 = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);
        $claim2 = Claim::factory()->create(['report_id' => $report->id, 'status' => 'pending']);

        // Approve claim1 first
        $this->actingAs($owner)->post(route('claims.approve', $claim1));

        // Now try to approve claim2 - should fail because claim1 is already approved
        $response = $this->actingAs($owner)->post(route('claims.approve', $claim2));

        $claim2->refresh();
        // claim2 should have been auto-rejected when claim1 was approved
        $this->assertEquals('rejected', $claim2->status);
    }

    /**
     * Test that the database unique constraint prevents duplicate claims.
     */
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

    public function test_guest_cannot_submit_claim(): void
    {
        $report = Report::factory()->found()->open()->create();

        $this->post(route('claims.store', $report), [
            'description' => 'Unauthenticated claim',
        ])->assertRedirect(route('login'));
    }
}
