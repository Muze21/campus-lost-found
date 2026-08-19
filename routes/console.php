<?php

use App\Models\Report;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

// Clean up expired anonymous reports daily
Schedule::call(function () {
    $expired = Report::where('is_anonymous', true)
        ->where('expires_at', '<', now())
        ->where('status', '!=', Report::STATUS_CLOSED)
        ->get();

    foreach ($expired as $report) {
        $report->update(['status' => Report::STATUS_CLOSED]);
        Log::info('Expired anonymous report closed', ['report_id' => $report->id]);
    }
})->daily()->name('cleanup-expired-anonymous-reports');
