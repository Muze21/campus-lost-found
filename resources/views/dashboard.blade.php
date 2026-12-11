@extends('layouts.app')
@section('title', 'Dashboard — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    {{-- Page Title Row --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-sand-300 pb-5">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">My Dashboard</h1>
            <p class="text-sm text-slate-600 mt-0.5">Manage your submitted reports, match alerts, and item claims.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('reports.index') }}" class="btn-outline !py-2 !px-4 !text-xs">Browse Registry</a>
            <a href="{{ route('reports.create') }}" class="btn-signal !py-2 !px-4 !text-xs">+ Report Item</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- My Reports --}}
        <section class="lg:col-span-8">
            <div class="lf-card overflow-hidden">
                <div class="px-5 py-3.5 bg-sand-100 border-b border-sand-300 flex items-center justify-between">
                    <h2 class="font-heading font-bold text-sm text-navy-900">My Reports</h2>
                    <a href="{{ route('reports.create') }}" class="text-xs font-bold text-signal-600 hover:underline">+ New Report</a>
                </div>

                <div class="divide-y divide-sand-200">
                    @forelse($myReports as $report)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-sand-50 transition-colors">
                            <div class="min-w-0">
                                <a href="{{ route('reports.show', $report) }}" class="font-bold text-sm text-navy-900 hover:text-signal-600 block truncate">
                                    {{ Str::limit($report->title, 52) }}
                                </a>
                                <div class="flex items-center gap-2.5 mt-1">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold uppercase {{ $report->type === 'lost' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $report->type }}
                                    </span>
                                    <span class="font-mono text-[11px] text-slate-500">{{ $report->date_occurred->format('M d, Y') }}</span>
                                </div>
                            </div>
                            <span class="shrink-0 text-xs px-2.5 py-1 rounded-md font-bold
                                {{ $report->status === 'open' ? 'bg-sky-100 text-sky-900' : '' }}
                                {{ $report->status === 'claimed' ? 'bg-amber-100 text-amber-900' : '' }}
                                {{ $report->status === 'resolved' ? 'bg-emerald-100 text-emerald-900' : '' }}
                                {{ $report->status === 'closed' ? 'bg-sand-200 text-slate-600' : '' }}
                            ">{{ ucfirst($report->status) }}</span>
                        </div>
                    @empty
                        <div class="p-8 text-center">
                            <p class="text-sm text-slate-600">You haven't submitted any reports yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- Notifications --}}
        <section class="lg:col-span-4">
            <div class="lf-card overflow-hidden flex flex-col h-full">
                <div class="px-5 py-3.5 bg-sand-100 border-b border-sand-300 flex items-center justify-between">
                    <h2 class="font-heading font-bold text-sm text-navy-900">Notifications</h2>
                    @if($notifications->isNotEmpty())
                        <form method="POST" action="{{ route('notifications.readAll') }}">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-signal-600 hover:underline">Mark all read</button>
                        </form>
                    @endif
                </div>

                <div class="divide-y divide-sand-200 flex-1">
                    @forelse($notifications as $notification)
                        <div class="p-4 bg-signal-50/40">
                            <p class="text-xs font-semibold text-navy-900 leading-relaxed">{{ $notification->data['message'] ?? 'New notification' }}</p>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-[11px] text-slate-500">{{ $notification->created_at->diffForHumans() }}</span>
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-bold text-navy-800 hover:text-signal-600">View →</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center">
                            <p class="text-xs text-slate-500">No unread notifications.</p>
                        </div>
                    @endforelse
                </div>

                <div class="px-5 py-3 bg-sand-100 border-t border-sand-200">
                    <a href="{{ route('notifications.index') }}" class="text-xs font-bold text-navy-800 hover:text-signal-600">View all notifications →</a>
                </div>
            </div>
        </section>
    </div>

    {{-- Top Matches --}}
    @if($recentMatches->isNotEmpty())
        <section class="lf-card overflow-hidden">
            <div class="px-5 py-3.5 bg-sand-100 border-b border-sand-300 flex items-center justify-between">
                <h2 class="font-heading font-bold text-sm text-navy-900">Top Matches for Your Reports</h2>
                <span class="font-mono text-[11px] font-semibold text-slate-500">Match Score</span>
            </div>
            <div class="divide-y divide-sand-200">
                @foreach($recentMatches as $match)
                    <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-sand-50">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <a href="{{ route('reports.show', $match->lostReport) }}" class="font-bold text-navy-900 hover:text-signal-600">
                                {{ Str::limit($match->lostReport->title, 34) }}
                            </a>
                            <span class="text-xs text-slate-400 font-bold">↔</span>
                            <a href="{{ route('reports.show', $match->foundReport) }}" class="font-bold text-navy-900 hover:text-signal-600">
                                {{ Str::limit($match->foundReport->title, 34) }}
                            </a>
                        </div>
                        <span class="self-start sm:self-auto px-2.5 py-0.5 rounded font-mono text-xs font-bold tabular-nums
                            {{ $match->score >= 75 ? 'bg-emerald-700 text-white' : 'bg-amber-200 text-amber-950' }}
                        ">{{ $match->score }}%</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- My Claims --}}
    @if($myClaims->isNotEmpty())
        <section class="lf-card overflow-hidden">
            <div class="px-5 py-3.5 bg-sand-100 border-b border-sand-300">
                <h2 class="font-heading font-bold text-sm text-navy-900">My Claims</h2>
            </div>
            <div class="divide-y divide-sand-200">
                @foreach($myClaims as $claim)
                    <div class="px-5 py-3.5 flex items-center justify-between gap-4 hover:bg-sand-50">
                        <div class="min-w-0">
                            <a href="{{ route('reports.show', $claim->report) }}" class="font-bold text-sm text-navy-900 hover:text-signal-600 block truncate">
                                {{ Str::limit($claim->report->title ?? 'Report', 50) }}
                            </a>
                            <p class="text-xs text-slate-500 mt-0.5">{{ $claim->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="shrink-0 text-xs px-2.5 py-0.5 rounded font-bold
                            {{ $claim->status === 'pending' ? 'bg-amber-100 text-amber-900' : '' }}
                            {{ $claim->status === 'approved' ? 'bg-emerald-100 text-emerald-900' : '' }}
                            {{ $claim->status === 'rejected' ? 'bg-red-100 text-red-900' : '' }}
                            {{ $claim->status === 'cancelled' ? 'bg-sand-200 text-slate-600' : '' }}
                        ">{{ ucfirst($claim->status) }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
