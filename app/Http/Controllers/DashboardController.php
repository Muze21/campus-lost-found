<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $myReports = Report::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $myClaims = $user->claims()
            ->with('report')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $unreadNotifications = $user->unreadNotifications()
            ->limit(10)
            ->get();

        // Recent matches for user's reports
        $reportIds = $user->reports()->pluck('id');
        $recentMatches = \App\Models\ReportMatch::query()
            ->where(function ($q) use ($reportIds) {
                $q->whereIn('lost_report_id', $reportIds)
                  ->orWhereIn('found_report_id', $reportIds);
            })
            ->where('status', \App\Models\ReportMatch::STATUS_PENDING)
            ->where('score', '>=', 50)
            ->with(['lostReport', 'foundReport'])
            ->orderByDesc('score')
            ->limit(10)
            ->get();

        return view('dashboard', [
            'myReports' => $myReports,
            'myClaims' => $myClaims,
            'notifications' => $unreadNotifications,
            'recentMatches' => $recentMatches,
        ]);
    }
}
