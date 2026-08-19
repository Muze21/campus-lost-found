<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Anyone (including guests) can view published reports.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Anyone can view a single report.
     */
    public function view(?User $user, Report $report): bool
    {
        return true;
    }

    /**
     * Authenticated users can create reports.
     * Anonymous reports are handled separately via AnonymousReportController.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the report owner or an admin can update a report.
     */
    public function update(User $user, Report $report): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $report->user_id === $user->id;
    }

    /**
     * Only the report owner or an admin can delete a report.
     */
    public function delete(User $user, Report $report): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $report->user_id === $user->id;
    }

    /**
     * Only admins can moderate reports.
     */
    public function moderate(User $user, Report $report): bool
    {
        return $user->is_admin;
    }
}
