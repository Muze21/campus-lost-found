<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\Report;
use App\Notifications\ClaimStatusChanged;
use App\Notifications\ClaimSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class ClaimController extends Controller
{
    /**
     * Submit a new claim on a found item.
     *
     * Uses database transaction with exclusive locking to prevent
     * race conditions where two users claim the same item simultaneously.
     */
    public function store(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('create', [Claim::class, $report]);

        // Rate limit: 10 claims per hour per user
        $key = 'claim-create:' . Auth::id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['description' => 'Too many claim attempts. Please try again later.']);
        }
        RateLimiter::hit($key, 3600);

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $claim = DB::transaction(function () use ($report, $validated) {
                // Re-fetch the report with a lock to prevent concurrent modification
                // SQLite uses IMMEDIATE transaction mode for write safety
                $lockedReport = Report::where('id', $report->id)
                    ->where('status', Report::STATUS_OPEN)
                    ->where('type', Report::TYPE_FOUND)
                    ->lockForUpdate()
                    ->first();

                if (!$lockedReport) {
                    throw new \RuntimeException('This item is no longer available for claims.');
                }

                // Check for existing approved claim (race condition protection)
                $existingApproved = Claim::where('report_id', $report->id)
                    ->where('status', Claim::STATUS_APPROVED)
                    ->exists();

                if ($existingApproved) {
                    throw new \RuntimeException('This item has already been claimed.');
                }

                return Claim::create([
                    'report_id' => $lockedReport->id,
                    'user_id' => Auth::id(),
                    'status' => Claim::STATUS_PENDING,
                    'description' => $validated['description'],
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['description' => $e->getMessage()]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Handle unique constraint violation (duplicate claim)
            if (str_contains($e->getMessage(), 'UNIQUE constraint failed') ||
                str_contains($e->getMessage(), 'unique violation')) {
                return back()->withErrors(['description' => 'You have already submitted a claim for this item.']);
            }
            throw $e;
        }

        AuditLog::record('claim.submitted', $claim, null, [
            'report_id' => $report->id,
            'status' => 'pending',
        ]);

        // Notify the report owner
        if ($report->user) {
            $report->user->notify(new ClaimSubmitted($claim));
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Claim submitted successfully!');
    }

    /**
     * Approve a claim (by report owner or admin).
     *
     * Uses exclusive transaction to prevent double-approval race condition.
     */
    public function approve(Claim $claim): RedirectResponse
    {
        $this->authorize('update', $claim);

        try {
            DB::transaction(function () use ($claim) {
                // Lock the claim and verify state
                $lockedClaim = Claim::where('id', $claim->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$lockedClaim->canTransitionTo(Claim::STATUS_APPROVED)) {
                    throw new \RuntimeException('This claim cannot be approved in its current state.');
                }

                // Check no other claim is already approved for this report
                $existingApproved = Claim::where('report_id', $lockedClaim->report_id)
                    ->where('id', '!=', $lockedClaim->id)
                    ->where('status', Claim::STATUS_APPROVED)
                    ->lockForUpdate()
                    ->exists();

                if ($existingApproved) {
                    throw new \RuntimeException('Another claim has already been approved for this item.');
                }

                $lockedClaim->transitionTo(Claim::STATUS_APPROVED);
                $lockedClaim->save();

                // Transition the report to claimed status
                $report = Report::where('id', $lockedClaim->report_id)->lockForUpdate()->firstOrFail();
                if ($report->canTransitionTo(Report::STATUS_CLAIMED)) {
                    $report->transitionTo(Report::STATUS_CLAIMED);
                    $report->save();
                }

                // Reject all other pending claims for this report
                Claim::where('report_id', $lockedClaim->report_id)
                    ->where('id', '!=', $lockedClaim->id)
                    ->where('status', Claim::STATUS_PENDING)
                    ->update(['status' => Claim::STATUS_REJECTED]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        $claim->refresh();

        AuditLog::record('claim.approved', $claim, ['status' => 'pending'], ['status' => 'approved']);

        // Notify the claimant
        $claim->user->notify(new ClaimStatusChanged($claim, 'pending'));

        return back()->with('success', 'Claim approved successfully!');
    }

    /**
     * Reject a claim.
     */
    public function reject(Claim $claim): RedirectResponse
    {
        $this->authorize('update', $claim);

        $oldStatus = $claim->status;

        if (!$claim->canTransitionTo(Claim::STATUS_REJECTED)) {
            return back()->withErrors(['error' => 'This claim cannot be rejected in its current state.']);
        }

        $claim->transitionTo(Claim::STATUS_REJECTED);
        $claim->save();

        AuditLog::record('claim.rejected', $claim, ['status' => $oldStatus], ['status' => 'rejected']);

        $claim->user->notify(new ClaimStatusChanged($claim, $oldStatus));

        return back()->with('success', 'Claim rejected.');
    }

    /**
     * Cancel own claim.
     */
    public function cancel(Claim $claim): RedirectResponse
    {
        $this->authorize('cancel', $claim);

        $oldStatus = $claim->status;

        if (!$claim->canTransitionTo(Claim::STATUS_CANCELLED)) {
            return back()->withErrors(['error' => 'This claim cannot be cancelled in its current state.']);
        }

        $claim->transitionTo(Claim::STATUS_CANCELLED);
        $claim->save();

        AuditLog::record('claim.cancelled', $claim, ['status' => $oldStatus], ['status' => 'cancelled']);

        return back()->with('success', 'Claim cancelled.');
    }
}
