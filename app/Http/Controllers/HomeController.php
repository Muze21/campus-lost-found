<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Display the landing home page.
     */
    public function index()
    {
        $stats = [
            'total_reports' => Report::where('status', '!=', Report::STATUS_CLOSED)->count(),
            'open_lost' => Report::where('type', Report::TYPE_LOST)->where('status', Report::STATUS_OPEN)->count(),
            'open_found' => Report::where('type', Report::TYPE_FOUND)->where('status', Report::STATUS_OPEN)->count(),
            'reunited' => Report::whereIn('status', [Report::STATUS_CLAIMED, Report::STATUS_RESOLVED])->count(),
        ];

        $recentLost = Report::with('user')
            ->where('type', Report::TYPE_LOST)
            ->where('status', Report::STATUS_OPEN)
            ->latest('date_occurred')
            ->take(4)
            ->get();

        $recentFound = Report::with('user')
            ->where('type', Report::TYPE_FOUND)
            ->where('status', Report::STATUS_OPEN)
            ->latest('date_occurred')
            ->take(4)
            ->get();

        return view('home', [
            'stats' => $stats,
            'recentLost' => $recentLost,
            'recentFound' => $recentFound,
            'categories' => Report::CATEGORIES,
        ]);
    }
}
