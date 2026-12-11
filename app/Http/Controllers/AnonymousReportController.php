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
     * Show the public Lost & Found report submission form.
     */
    public function create(): View
    {
        return view('reports.anonymous-create', [
            'categories' => Report::CATEGORIES,
        ]);
    }

    /**
     * Store a new public anonymous report.
     * No login required. No image upload. Contact phone required for Lost items (admin-only visibility).
     */
    public function store(Request $request): RedirectResponse
    {
        // Rate limit: 5 reports per hour per IP
        $key = 'anonymous-report:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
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
            'contact_phone.required_if' => 'Nomor telepon / WhatsApp wajib diisi untuk laporan barang hilang agar petugas dapat menghubungi Anda.',
            'contact_phone.regex' => 'Format nomor telepon tidak valid. Gunakan angka 7–30 karakter (contoh: 081234567890).',
        ]);

        $editToken = Str::random(64);

        $report = Report::create([
            'user_id' => null,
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

        // Run automated 5-signal matching for staff review
        FindMatchesJob::dispatch($report->id);

        $editUrl = route('anonymous.edit', ['report' => $report, 'token' => $editToken]);

        return redirect()->route('anonymous.submitted')
            ->with('success', 'Laporan Anda berhasil dikirim ke petugas Lost & Found.')
            ->with('submitted_ticket', [
                'id' => $report->id,
                'type' => $report->type,
                'title' => $report->title,
                'category' => $report->category,
                'location' => $report->location,
                'date_occurred' => $report->date_occurred->format('M d, Y'),
                'has_phone' => !empty($report->contact_phone),
                'edit_url' => $editUrl,
            ]);
    }

    /**
     * Public confirmation page after submitting/updating a report.
     * Shows ONLY the visitor's own ticket receipt — never exposes other reports or inventory.
     */
    public function submitted(): View|RedirectResponse
    {
        $ticket = session('submitted_ticket');

        if (!$ticket) {
            return redirect()->route('home');
        }

        return view('reports.submitted', [
            'ticket' => $ticket,
        ]);
    }

    /**
     * Edit own anonymous report (requires matching 64-char edit_token in URL).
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
     * Update own anonymous report (requires matching 64-char edit_token in URL).
     */
    public function update(Request $request, Report $report, string $token): RedirectResponse
    {
        $this->verifyEditToken($report, $token);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'in:' . implode(',', Report::CATEGORIES)],
            'location' => ['required', 'string', 'max:255'],
            'contact_phone' => [$report->type === Report::TYPE_LOST ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'date_occurred' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'contact_phone.required' => 'Nomor telepon / WhatsApp wajib diisi untuk laporan barang hilang.',
            'contact_phone.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $oldValues = $report->only(['title', 'description', 'category', 'location', 'contact_phone']);
        $report->update($validated);

        AuditLog::record('report.anonymous_updated', $report, $oldValues, [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'location' => $validated['location'],
        ], null);

        FindMatchesJob::dispatch($report->id);

        $editUrl = route('anonymous.edit', ['report' => $report, 'token' => $token]);

        return redirect()->route('anonymous.submitted')
            ->with('success', 'Laporan Anda berhasil diperbarui.')
            ->with('submitted_ticket', [
                'id' => $report->id,
                'type' => $report->type,
                'title' => $report->title,
                'category' => $report->category,
                'location' => $report->location,
                'date_occurred' => $report->date_occurred->format('M d, Y'),
                'has_phone' => !empty($report->contact_phone),
                'edit_url' => $editUrl,
            ]);
    }

    /**
     * Verify that the edit_token matches using timing-attack safe hash_equals.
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
