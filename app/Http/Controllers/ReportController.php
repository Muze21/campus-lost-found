<?php

namespace App\Http\Controllers;

use App\Jobs\FindMatchesJob;
use App\Models\AuditLog;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function create(): View
    {
        $this->authorize('create', Report::class);

        return view('reports.create', [
            'categories' => Report::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Report::class);

        $key = 'report-create:' . Auth::id();
        if (RateLimiter::tooManyAttempts($key, 30)) {
            return back()->withErrors(['title' => 'Too many reports submitted. Please try again later.'])->withInput();
        }
        RateLimiter::hit($key, 3600);

        $validated = $request->validate([
            'type' => ['required', 'in:' . implode(',', Report::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'contact_phone' => ['required_if:type,lost', 'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'contact_phone.required_if' => 'Nomor telepon / WhatsApp wajib diisi untuk laporan barang hilang.',
            'contact_phone.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $report = Report::create([
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'location' => $validated['location'],
            'contact_phone' => $validated['contact_phone'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'date_occurred' => $validated['date_occurred'],
            'status' => Report::STATUS_OPEN,
        ]);

        AuditLog::record('report.created', $report, null, [
            'type' => $report->type,
            'title' => $report->title,
            'category' => $report->category,
        ]);

        FindMatchesJob::dispatch($report->id);

        return redirect()->route('reports.show', $report)
            ->with('success', ucfirst($report->type) . ' report logged successfully!');
    }

    public function show(Report $report): View
    {
        $this->authorize('view', $report);

        $report->load(['user', 'claims.user']);

        if ($report->type === Report::TYPE_LOST) {
            $matches = $report->lostMatches()->with('foundReport.user')
                ->orderByDesc('score')
                ->limit(20)
                ->get();
        } else {
            $matches = $report->foundMatches()->with('lostReport.user')
                ->orderByDesc('score')
                ->limit(20)
                ->get();
        }

        return view('reports.show', [
            'report' => $report,
            'matches' => $matches,
        ]);
    }

    public function edit(Report $report): View
    {
        $this->authorize('update', $report);

        return view('reports.edit', [
            'report' => $report,
            'categories' => Report::CATEGORIES,
        ]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('update', $report);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'contact_phone' => [$report->type === Report::TYPE_LOST ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'contact_phone.required' => 'Nomor telepon / WhatsApp wajib diisi untuk laporan barang hilang.',
            'contact_phone.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $oldValues = $report->only(['title', 'description', 'category', 'location', 'contact_phone', 'date_occurred']);
        $report->update($validated);

        AuditLog::record('report.updated', $report, $oldValues, $validated);

        $significantFields = ['title', 'description', 'category', 'location', 'date_occurred'];
        $changed = array_intersect_key(
            array_diff_assoc($validated, $oldValues),
            array_flip($significantFields)
        );
        if (!empty($changed)) {
            FindMatchesJob::dispatch($report->id);
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'Report updated successfully!');
    }

    public function updateStatus(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('update', $report);

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', Report::STATUSES)],
        ]);

        $newStatus = $validated['status'];
        if (!$report->canTransitionTo($newStatus)) {
            return back()->withErrors(['status' => "Cannot transition report from '{$report->status}' to '{$newStatus}'."]);
        }

        $oldStatus = $report->status;
        $report->transitionTo($newStatus);
        $report->save();

        AuditLog::record('report.status_changed', $report, ['status' => $oldStatus], ['status' => $newStatus]);

        return back()->with('success', 'Report status updated to ' . ucfirst($newStatus) . '.');
    }

    public function markResolved(Report $report): RedirectResponse
    {
        $this->authorize('update', $report);

        if (!$report->canTransitionTo(Report::STATUS_RESOLVED)) {
            return back()->withErrors(['status' => 'This report cannot be marked as resolved in its current state.']);
        }

        $oldStatus = $report->status;
        $report->transitionTo(Report::STATUS_RESOLVED);
        $report->save();

        AuditLog::record('report.resolved', $report, ['status' => $oldStatus], ['status' => Report::STATUS_RESOLVED]);

        return back()->with('success', 'Report marked as returned and resolved!');
    }

    public function destroy(Report $report): RedirectResponse
    {
        $this->authorize('delete', $report);

        $oldValues = $report->toArray();

        $report->update(['status' => Report::STATUS_CLOSED]);

        AuditLog::record('report.deleted', $report, $oldValues, ['status' => Report::STATUS_CLOSED]);

        return redirect()->route('admin.reports')
            ->with('success', 'Report has been closed.');
    }
}
