@extends('layouts.app')
@section('title', 'Admin Dashboard — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Admin Dashboard</h1>
        <div class="flex gap-2">
            <a href="{{ route('admin.reports') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">All Reports →</a>
            <a href="{{ route('admin.audit-logs') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700 ml-4">Audit Logs →</a>
        </div>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        @foreach([
            ['Total Users', $stats['total_users'], 'bg-blue-50 text-blue-700'],
            ['Total Reports', $stats['total_reports'], 'bg-gray-50 text-gray-700'],
            ['Open Reports', $stats['open_reports'], 'bg-green-50 text-green-700'],
            ['Pending Claims', $stats['pending_claims'], 'bg-yellow-50 text-yellow-700'],
            ['Anonymous', $stats['anonymous_reports'], 'bg-purple-50 text-purple-700'],
        ] as [$label, $value, $colors])
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
                <p class="text-xs font-medium text-gray-500">{{ $label }}</p>
                <p class="text-2xl font-bold {{ explode(' ', $colors)[1] }} mt-1">{{ number_format($value) }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Recent Reports --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-900 mb-4">Recent Reports</h2>
            @forelse($recentReports as $report)
                <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                    <div>
                        <a href="{{ route('reports.show', $report) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600">{{ Str::limit($report->title, 35) }}</a>
                        <p class="text-xs text-gray-500">{{ $report->user->name ?? 'Anonymous' }} · {{ $report->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="text-xs px-1.5 py-0.5 rounded {{ $report->type === 'lost' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">{{ ucfirst($report->type) }}</span>
                        <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ ucfirst($report->status) }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No reports yet.</p>
            @endforelse
        </div>

        {{-- Recent Audit Logs --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-900 mb-4">Recent Activity</h2>
            @forelse($recentAuditLogs as $log)
                <div class="flex items-start justify-between py-2 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                    <div>
                        <p class="text-sm text-gray-900">
                            <span class="font-medium">{{ $log->user->name ?? 'System' }}</span>
                            <span class="text-gray-500">{{ str_replace('.', ' ', $log->action) }}</span>
                        </p>
                        <p class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No activity yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
