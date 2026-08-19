<?php

namespace App\Http\Controllers;

use App\Jobs\FindMatchesJob;
use App\Models\AuditLog;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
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

        $reports = Report::query()
            ->with('user') // Eager load to prevent N+1
            ->search($filters)
            ->notExpired()
            ->orderByRelevance($filters['sort'] ?? 'newest')
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', [
            'reports' => $reports,
            'filters' => $filters,
            'categories' => Report::CATEGORIES,
        ]);
    }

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

        // Rate limit: 10 reports per hour per user
        $key = 'report-create:' . Auth::id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return back()->withErrors(['title' => 'Too many reports submitted. Please try again later.'])->withInput();
        }
        RateLimiter::hit($key, 3600);

        $validated = $request->validate([
            'type' => ['required', 'in:' . implode(',', Report::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,gif,webp', 'max:5120'], // 5MB max
        ]);

        // Handle image upload securely
        $imagePath = null;
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            // Additional security: verify it's actually an image
            $imageInfo = @getimagesize($file->getPathname());
            if ($imageInfo === false) {
                return back()->withErrors(['image' => 'The file is not a valid image.'])->withInput();
            }

            $imagePath = $file->store('reports', 'public');
        }

        $report = Report::create([
            'user_id' => Auth::id(),
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'location' => $validated['location'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'date_occurred' => $validated['date_occurred'],
            'image_path' => $imagePath,
            'status' => Report::STATUS_OPEN,
        ]);

        AuditLog::record('report.created', $report, null, [
            'type' => $report->type,
            'title' => $report->title,
            'category' => $report->category,
        ]);

        // Dispatch matching job
        FindMatchesJob::dispatch($report->id);

        return redirect()->route('reports.show', $report)
            ->with('success', ucfirst($report->type) . ' report created successfully!');
    }

    public function show(Report $report): View
    {
        $this->authorize('view', $report);

        $report->load(['user', 'claims.user']);

        // Load matches with the other report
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

        $userClaim = null;
        if (Auth::check() && $report->type === Report::TYPE_FOUND) {
            $userClaim = $report->claims()->where('user_id', Auth::id())->first();
        }

        return view('reports.show', [
            'report' => $report,
            'matches' => $matches,
            'userClaim' => $userClaim,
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
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,gif,webp', 'max:5120'],
        ]);

        $oldValues = $report->only(['title', 'description', 'category', 'location', 'date_occurred']);

        // Handle image upload
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $imageInfo = @getimagesize($file->getPathname());
            if ($imageInfo === false) {
                return back()->withErrors(['image' => 'The file is not a valid image.'])->withInput();
            }

            // Delete old image
            if ($report->image_path) {
                Storage::disk('public')->delete($report->image_path);
            }

            $validated['image_path'] = $file->store('reports', 'public');
        }

        // Remove 'image' key since we store 'image_path'
        unset($validated['image']);

        $report->update($validated);

        AuditLog::record('report.updated', $report, $oldValues, $validated);

        // Re-run matching if significant fields changed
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

    public function destroy(Report $report): RedirectResponse
    {
        $this->authorize('delete', $report);

        $oldValues = $report->toArray();

        // Delete image file
        if ($report->image_path) {
            Storage::disk('public')->delete($report->image_path);
        }

        // Close the report instead of hard-deleting to preserve audit trail
        $report->update(['status' => Report::STATUS_CLOSED]);

        AuditLog::record('report.deleted', $report, $oldValues, ['status' => Report::STATUS_CLOSED]);

        return redirect()->route('reports.index')
            ->with('success', 'Report has been closed.');
    }
}
