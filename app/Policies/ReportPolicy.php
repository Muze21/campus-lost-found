<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Only authorized staff/admins can browse the Lost & Found inventory.
     */
    public function viewAny(?User $user): bool
    {
        return (bool) $user?->is_admin;
    }

    /**
     * Only authorized staff/admins can view report details and private contact numbers.
     */
    public function view(?User $user, Report $report): bool
    {
        return (bool) $user?->is_admin;
    }

    /**
     * Staff/admins can log walk-in reports directly in the console.
     * Public visitors submit anonymously via AnonymousReportController.
     */
    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    /**
     * Only admins can update reports via the authenticated console.
     */
    public function update(User $user, Report $report): bool
    {
        return (bool) $user->is_admin;
    }

    /**
     * Only admins can close/delete reports via the authenticated console.
     */
    public function delete(User $user, Report $report): bool
    {
        return (bool) $user->is_admin;
    }

    /**
     * Only admins can moderate reports.
     */
    public function moderate(User $user, Report $report): bool
    {
        return (bool) $user->is_admin;
    }
}
