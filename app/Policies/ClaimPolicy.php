<?php

namespace App\Policies;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;

class ClaimPolicy
{
    /**
     * User can create a claim if:
     * - The report is a found item
     * - The report is open (claimable)
     * - The user doesn't own the report (can't claim your own find)
     * - The user hasn't already submitted a claim for this report
     */
    public function create(User $user, Report $report): bool
    {
        if ($report->type !== Report::TYPE_FOUND) {
            return false;
        }

        if (!$report->isClaimable()) {
            return false;
        }

        // Can't claim your own report
        if ($report->user_id === $user->id) {
            return false;
        }

        // Can't submit duplicate claims (also enforced by DB unique constraint)
        return !Claim::where('report_id', $report->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Only the report owner or admin can approve/reject claims.
     */
    public function update(User $user, Claim $claim): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $claim->report->user_id === $user->id;
    }

    /**
     * Only the claim owner can cancel their claim.
     */
    public function cancel(User $user, Claim $claim): bool
    {
        return $claim->user_id === $user->id && $claim->isPending();
    }

    /**
     * View claim details.
     */
    public function view(User $user, Claim $claim): bool
    {
        if ($user->is_admin) {
            return true;
        }

        // Claim owner or report owner
        return $claim->user_id === $user->id
            || $claim->report->user_id === $user->id;
    }
}
