<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Admin dashboard with system statistics.
     */
    public function dashboard(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_reports' => Report::count(),
            'open_reports' => Report::where('status', Report::STATUS_OPEN)->count(),
            'lost_reports' => Report::where('type', Report::TYPE_LOST)->count(),
            'found_reports' => Report::where('type', Report::TYPE_FOUND)->count(),
            'total_claims' => Claim::count(),
            'pending_claims' => Claim::where('status', Claim::STATUS_PENDING)->count(),
            'approved_claims' => Claim::where('status', Claim::STATUS_APPROVED)->count(),
            'anonymous_reports' => Report::where('is_anonymous', true)->count(),
        ];

        $recentReports = Report::with('user')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $recentAuditLogs = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentReports' => $recentReports,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }

    /**
     * View all reports for moderation.
     */
    public function reports(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:lost,found'],
            'category' => ['nullable', 'in:' . implode(',', Report::CATEGORIES)],
            'status' => ['nullable', 'in:' . implode(',', Report::STATUSES)],
        ]);

        $reports = Report::with('user')
            ->search($filters)
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'filters' => $filters,
            'categories' => Report::CATEGORIES,
        ]);
    }

    /**
     * Moderate a report (close/remove inappropriate content).
     */
    public function moderateReport(Request $request, Report $report): RedirectResponse
    {
        $action = $request->validate([
            'action' => ['required', 'in:close,remove_image'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $oldValues = ['status' => $report->status, 'image_path' => $report->image_path];

        if ($action['action'] === 'close') {
            $report->update(['status' => Report::STATUS_CLOSED]);

            AuditLog::record('report.moderated_closed', $report, $oldValues, [
                'status' => Report::STATUS_CLOSED,
                'reason' => $action['reason'],
            ]);

            return back()->with('success', 'Report has been closed by admin.');
        }

        if ($action['action'] === 'remove_image' && $report->image_path) {
            Storage::disk('public')->delete($report->image_path);
            $report->update(['image_path' => null]);

            AuditLog::record('report.moderated_image_removed', $report, $oldValues, [
                'image_path' => null,
                'reason' => $action['reason'],
            ]);

            return back()->with('success', 'Image has been removed from report.');
        }

        return back()->withErrors(['action' => 'Invalid moderation action.']);
    }

    /**
     * Resolve a disputed claim (admin-only).
     */
    public function resolveDispute(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'claim_id' => ['nullable', 'exists:claims,id'],
            'resolution' => ['required', 'in:approve_claim,reject_all,close_report'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $oldValues = ['status' => $report->status];

        if ($validated['resolution'] === 'approve_claim' && !empty($validated['claim_id'])) {
            $claim = Claim::findOrFail($validated['claim_id']);

            // Approve the selected claim and reject others
            $claim->update(['status' => Claim::STATUS_APPROVED]);
            Claim::where('report_id', $report->id)
                ->where('id', '!=', $claim->id)
                ->where('status', Claim::STATUS_PENDING)
                ->update(['status' => Claim::STATUS_REJECTED]);

            if ($report->canTransitionTo(Report::STATUS_CLAIMED)) {
                $report->transitionTo(Report::STATUS_CLAIMED);
                $report->save();
            }

            AuditLog::record('admin.dispute_resolved', $report, $oldValues, [
                'resolution' => 'approved_claim',
                'claim_id' => $claim->id,
                'reason' => $validated['reason'],
            ]);

            return back()->with('success', 'Dispute resolved: claim approved.');
        }

        if ($validated['resolution'] === 'reject_all') {
            Claim::where('report_id', $report->id)
                ->where('status', Claim::STATUS_PENDING)
                ->update(['status' => Claim::STATUS_REJECTED]);

            AuditLog::record('admin.dispute_resolved', $report, $oldValues, [
                'resolution' => 'rejected_all',
                'reason' => $validated['reason'],
            ]);

            return back()->with('success', 'All claims rejected.');
        }

        if ($validated['resolution'] === 'close_report') {
            $report->update(['status' => Report::STATUS_CLOSED]);

            AuditLog::record('admin.dispute_resolved', $report, $oldValues, [
                'resolution' => 'closed_report',
                'reason' => $validated['reason'],
            ]);

            return back()->with('success', 'Report closed.');
        }

        return back()->withErrors(['resolution' => 'Invalid resolution.']);
    }

    /**
     * View audit logs.
     */
    public function auditLogs(Request $request): View
    {
        $logs = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('admin.audit-logs', ['logs' => $logs]);
    }
}
