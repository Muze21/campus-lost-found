<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\Report;
use App\Models\ReportMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Staff / Admin dashboard with Lost & Found overview and live automated matches.
     */
    public function dashboard(): View
    {
        $stats = [
            'total_reports' => Report::count(),
            'open_lost' => Report::where('type', Report::TYPE_LOST)->where('status', Report::STATUS_OPEN)->count(),
            'open_found' => Report::where('type', Report::TYPE_FOUND)->where('status', Report::STATUS_OPEN)->count(),
            'reunited' => Report::whereIn('status', [Report::STATUS_CLAIMED, Report::STATUS_RESOLVED])->count(),
            'pending_matches' => ReportMatch::where('score', '>=', 50)
                ->whereHas('lostReport', fn ($q) => $q->where('status', Report::STATUS_OPEN))
                ->whereHas('foundReport', fn ($q) => $q->where('status', Report::STATUS_OPEN))
                ->count(),
        ];

        $topMatches = ReportMatch::with(['lostReport', 'foundReport'])
            ->whereHas('lostReport', fn ($q) => $q->where('status', Report::STATUS_OPEN))
            ->whereHas('foundReport', fn ($q) => $q->where('status', Report::STATUS_OPEN))
            ->orderByDesc('score')
            ->limit(8)
            ->get();

        $recentReports = Report::with('user')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $recentAuditLogs = AuditLog::with('user')
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'topMatches' => $topMatches,
            'recentReports' => $recentReports,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }

    /**
     * Full Lost & Found inventory table (Admin-only).
     */
    public function reports(Request $request): View
    {
        $filters = $request->validate([
            'keyword' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:lost,found'],
            'category' => ['nullable', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', 'in:' . implode(',', Report::STATUSES)],
            'sort' => ['nullable', 'in:newest,oldest,title'],
        ]);

        $reports = Report::with('user')
            ->search($filters)
            ->orderByRelevance($filters['sort'] ?? 'newest')
            ->paginate(25)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'filters' => $filters,
            'categories' => Report::CATEGORIES,
        ]);
    }

    /**
     * Moderate a report (close or resolve).
     */
    public function moderateReport(Request $request, Report $report): RedirectResponse
    {
        $action = $request->validate([
            'action' => ['required', 'in:close,resolve'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $oldValues = ['status' => $report->status];

        if ($action['action'] === 'close') {
            $report->update(['status' => Report::STATUS_CLOSED]);

            AuditLog::record('report.moderated_closed', $report, $oldValues, [
                'status' => Report::STATUS_CLOSED,
                'reason' => $action['reason'],
            ]);

            return back()->with('success', 'Report has been closed by admin.');
        }

        if ($action['action'] === 'resolve') {
            $report->update(['status' => Report::STATUS_RESOLVED]);

            AuditLog::record('report.moderated_resolved', $report, $oldValues, [
                'status' => Report::STATUS_RESOLVED,
                'reason' => $action['reason'],
            ]);

            return back()->with('success', 'Report has been marked as returned.');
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
