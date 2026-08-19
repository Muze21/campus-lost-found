@extends('layouts.app')
@section('title', 'Dashboard — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Notifications --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-gray-900">Notifications</h2>
                    @if($notifications->isNotEmpty())
                        <form method="POST" action="{{ route('notifications.readAll') }}">
                            @csrf
                            <button type="submit" class="text-xs text-indigo-600 hover:text-indigo-700 font-medium">Mark all read</button>
                        </form>
                    @endif
                </div>
                @forelse($notifications as $notification)
                    <div class="mb-3 p-3 bg-indigo-50 rounded-lg border border-indigo-100">
                        <p class="text-sm text-gray-800">{{ $notification->data['message'] ?? 'New notification' }}</p>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</span>
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="text-xs text-indigo-600 hover:text-indigo-700">View</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No unread notifications.</p>
                @endforelse
                <a href="{{ route('notifications.index') }}" class="block mt-3 text-sm text-indigo-600 hover:text-indigo-700 font-medium">View all →</a>
            </div>
        </div>

        {{-- My Reports --}}
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-gray-900">My Reports</h2>
                    <a href="{{ route('reports.create') }}" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">+ New Report</a>
                </div>
                @forelse($myReports as $report)
                    <div class="flex items-center justify-between py-3 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                        <div>
                            <a href="{{ route('reports.show', $report) }}" class="font-medium text-sm text-gray-900 hover:text-indigo-600 transition">{{ Str::limit($report->title, 40) }}</a>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span class="text-xs px-1.5 py-0.5 rounded {{ $report->type === 'lost' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">{{ ucfirst($report->type) }}</span>
                                <span class="text-xs text-gray-400">{{ $report->date_occurred->format('M d') }}</span>
                            </div>
                        </div>
                        <span class="text-xs px-2 py-0.5 rounded font-medium
                            {{ $report->status === 'open' ? 'bg-blue-50 text-blue-700' : '' }}
                            {{ $report->status === 'claimed' ? 'bg-yellow-50 text-yellow-700' : '' }}
                            {{ $report->status === 'resolved' ? 'bg-green-50 text-green-700' : '' }}
                            {{ $report->status === 'closed' ? 'bg-gray-100 text-gray-500' : '' }}
                        ">{{ ucfirst($report->status) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">You haven't submitted any reports yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Matches --}}
    @if($recentMatches->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-900 mb-4">Top Matches for Your Reports</h2>
            <div class="space-y-3">
                @foreach($recentMatches as $match)
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                        <div class="flex-1">
                            <a href="{{ route('reports.show', $match->lostReport) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600">{{ Str::limit($match->lostReport->title, 30) }}</a>
                            <span class="text-xs text-gray-400 mx-2">↔</span>
                            <a href="{{ route('reports.show', $match->foundReport) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600">{{ Str::limit($match->foundReport->title, 30) }}</a>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold
                            {{ $match->score >= 75 ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}
                        ">{{ $match->score }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- My Claims --}}
    @if($myClaims->isNotEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-900 mb-4">My Claims</h2>
            @foreach($myClaims as $claim)
                <div class="flex items-center justify-between py-3 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                    <div>
                        <a href="{{ route('reports.show', $claim->report) }}" class="font-medium text-sm text-gray-900 hover:text-indigo-600">{{ Str::limit($claim->report->title ?? 'Report', 40) }}</a>
                        <p class="text-xs text-gray-500 mt-0.5">{{ $claim->created_at->diffForHumans() }}</p>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded font-medium
                        {{ $claim->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : '' }}
                        {{ $claim->status === 'approved' ? 'bg-green-100 text-green-800' : '' }}
                        {{ $claim->status === 'rejected' ? 'bg-red-100 text-red-800' : '' }}
                        {{ $claim->status === 'cancelled' ? 'bg-gray-100 text-gray-500' : '' }}
                    ">{{ ucfirst($claim->status) }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
