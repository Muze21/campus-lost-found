<?php

namespace App\Http\Controllers;

use App\Jobs\FindMatchesJob;
use App\Models\AuditLog;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AnonymousReportController extends Controller
{
    /**
     * Show the form for creating an anonymous report.
     */
    public function create(): View
    {
        return view('reports.anonymous-create', [
            'categories' => Report::CATEGORIES,
        ]);
    }

    /**
     * Store a new anonymous report.
     * No authentication required. No image upload allowed.
     * Report expires after 30 days.
     */
    public function store(Request $request): RedirectResponse
    {
        // Rate limit: 3 anonymous reports per hour per IP
        $key = 'anonymous-report:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return back()->withErrors(['title' => 'Too many anonymous reports. Please try again later.'])->withInput();
        }
        RateLimiter::hit($key, 3600);

        $validated = $request->validate([
            'type' => ['required', 'in:' . implode(',', Report::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
        ]);

        // Secure 64-character random token for editing without authentication
        $editToken = Str::random(64);

        $report = Report::create([
            'user_id' => null,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'location' => $validated['location'],
            'date_occurred' => $validated['date_occurred'],
            'status' => Report::STATUS_OPEN,
            'is_anonymous' => true,
            'anonymous_token' => $editToken,
            'edit_token' => $editToken,
            'expires_at' => now()->addDays(30),
        ]);

        AuditLog::record('report.anonymous_created', $report, null, [
            'type' => $report->type,
            'title' => $report->title,
            'ip' => $request->ip(),
        ], null);

        // Dispatch matching
        FindMatchesJob::dispatch($report->id);

        // Store the token in session so the creator can easily access/edit it from their session
        $tokens = $request->session()->get('anonymous_tokens', []);
        $tokens[$report->id] = $editToken;
        $request->session()->put('anonymous_tokens', $tokens);

        $editUrl = route('anonymous.edit', ['report' => $report, 'token' => $editToken]);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Anonymous report created! It will expire in 30 days.')
            ->with('edit_token', $editToken)
            ->with('edit_url', $editUrl);
    }

    /**
     * Edit an anonymous report (requires matching edit_token in URL).
     */
    public function edit(Request $request, Report $report, string $token): View
    {
        $this->verifyEditToken($report, $token);

        return view('reports.edit', [
            'report' => $report,
            'categories' => Report::CATEGORIES,
            'isAnonymous' => true,
            'editToken' => $token,
        ]);
    }

    /**
     * Update an anonymous report (requires matching edit_token in URL).
     */
    public function update(Request $request, Report $report, string $token): RedirectResponse
    {
        $this->verifyEditToken($report, $token);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $oldValues = $report->only(['title', 'description', 'category', 'location']);
        $report->update($validated);

        AuditLog::record('report.anonymous_updated', $report, $oldValues, $validated, null);

        return redirect()->route('reports.show', $report)
            ->with('success', 'Report updated successfully.')
            ->with('edit_token', $token)
            ->with('edit_url', route('anonymous.edit', ['report' => $report, 'token' => $token]));
    }

    /**
     * Verify that the edit_token matches using timing-attack safe hash_equals.
     * Returns 404 (Not Found) if invalid to prevent IDOR / information disclosure.
     */
    private function verifyEditToken(Report $report, string $token): void
    {
        if (!$report->is_anonymous) {
            abort(404);
        }

        $storedToken = $report->edit_token ?? $report->anonymous_token;

        if (empty($storedToken) || empty($token) || !hash_equals($storedToken, $token)) {
            abort(404);
        }
    }
}
